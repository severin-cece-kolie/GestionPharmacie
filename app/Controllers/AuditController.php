<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Request;

final class AuditController extends Controller
{
    /** Mots de l'ecran dont le code enregistre est different. */
    private const CODES = ['livraison' => 'achat', 'compte' => 'utilisateur', 'correction' => 'ajustement', 'ajout' => 'creation'];

    public function __construct(private readonly Db $db)
    {
    }

    public function index(Request $request): void
    {
        $keyword = $request->query('q');
        $where = '1 = 1';
        $params = [];
        if ($keyword !== '') {
            $where = "(a.action LIKE ? ESCAPE '\\' OR a.identifiant LIKE ? ESCAPE '\\')";
            $params = [Db::like(self::CODES[mb_strtolower($keyword)] ?? $keyword), Db::like($keyword)];
        }
        $this->render('audit', 'Historique des actions', [
            'list' => $this->db->paginate('a.*, u.nom AS utilisateur', 'audit_log a LEFT JOIN utilisateurs u ON u.id = a.utilisateur_id', $where, $params, 'a.id DESC', $request->pageNumber(), 30),
            'keyword' => $keyword,
        ]);
    }
}
