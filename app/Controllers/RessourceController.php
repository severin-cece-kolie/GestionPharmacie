<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Model;
use App\Services\Audit;

/**
 * Liste, ajout, modification et suppression d'un referentiel simple.
 * Les classes filles decrivent seulement ce qui change.
 */
abstract class RessourceController extends Controller
{
    /** @var array{page:string,entity:string,title:string,singular:string,icon:string,add:string,search:string,manage:string,delete:string,empty:string} */
    protected array $meta;
    /** Colonne « actif » presente : la ligne peut etre archivee. */
    protected bool $archivable = false;

    public function __construct(protected readonly Model $model, protected readonly Audit $audit, protected readonly Db $db)
    {
    }

    /** @return array<string,callable(array):string> titre de colonne => cellule HTML echappee */
    abstract protected function columns(): array;

    /** @return list<string> */
    abstract protected function fields(): array;

    abstract protected function validate(Validator $validator): void;

    abstract protected function form(Form $form): string;

    public function index(Request $request): void
    {
        $keyword = $request->query('q');
        $this->render('ressource/index', $this->meta['title'], [
            'meta' => $this->meta,
            'columns' => $this->columns(),
            'list' => $this->model->paginate($keyword, $request->pageNumber()),
            'keyword' => $keyword,
        ]);
    }

    public function create(Request $request): void
    {
        $this->save($request, null);
    }

    public function edit(Request $request): void
    {
        $this->save($request, $this->model->find($request->id()) ?? throw HttpException::notFound());
    }

    public function delete(Request $request): void
    {
        $id = $request->id();
        try {
            $this->db->transaction(function () use ($id): void {
                $row = $this->model->find($id) ?? throw new BusinessException("Cet élément n'existe plus.");
                if ($reason = $this->model->deletionBlocker($id)) {
                    throw new BusinessException($reason);
                }
                $this->model->delete($id);
                $this->audit->log($this->meta['entity'] . '.suppression', $this->meta['entity'], $id, $row);
            });
        } catch (BusinessException $exception) {
            $this->redirect(url($this->meta['page']), $exception->getMessage(), 'danger');
        }
        $this->redirect(url($this->meta['page']), 'Suppression effectuée.');
    }

    private function save(Request $request, ?array $row): void
    {
        $values = $row ?? ['actif' => 1];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only(...$this->fields());
            $validator = new Validator($values);
            $this->validate($validator);
            if ($this->archivable) {
                $values['actif'] = $row === null ? 1 : (int) ($request->input('actif') === '1');
                $validator->clean['actif'] = $values['actif'];
            }
            if ($validator->ok()) {
                try {
                    $this->db->transaction(function () use ($row, $validator): void {
                        $id = $row === null ? $this->model->create($validator->clean) : (int) $row['id'];
                        if ($row !== null) {
                            $this->model->update($id, $validator->clean);
                        }
                        $this->audit->log(
                            $this->meta['entity'] . ($row === null ? '.creation' : '.modification'),
                            $this->meta['entity'],
                            $id,
                            $row === null ? $validator->clean : Audit::diff($row, $validator->clean)
                        );
                    });
                    $this->redirect(url($this->meta['page']), $row === null ? 'Ajout enregistré.' : 'Modifications enregistrées.');
                } catch (\PDOException $exception) {
                    if (!Db::isUniqueViolation($exception)) {
                        throw $exception;
                    }
                    $validator->fail('nom', 'Ce nom existe déjà.');
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('ressource/form', $row === null ? $this->meta['add'] : 'Modifier ' . $this->meta['singular'], [
            'meta' => $this->meta,
            'row' => $row,
            'values' => $values,
            'archivable' => $this->archivable,
            'errors' => $errors,
            'fieldsHtml' => $this->form(new Form($values, $errors)),
        ]);
    }

    protected static function text(string $key): callable
    {
        return static fn (array $row): string => h(($row[$key] ?? '') === '' ? '–' : $row[$key]);
    }

    protected static function active(): callable
    {
        return static fn (array $row): string => (int) $row['actif'] ? badge('Actif', 'success') : badge('Archivé');
    }
}
