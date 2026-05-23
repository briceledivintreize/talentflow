<?php
// src/Core/RBAC.php

namespace App\Core;

class RBAC
{
    /**
     * Retourne les permissions de l'admin connecté.
     */
    public static function permissions(): array
    {
        return json_decode($_SESSION['admin_permissions'] ?? '{}', true) ?: [];
    }

    /**
     * Vérifie si l'admin possède une permission.
     */
    public static function can(string $permission): bool
    {
        // super_admin bypass total
        if (($_SESSION['admin_role'] ?? '') === 'super_admin') return true;

        $perms = self::permissions();
        return !empty($perms[$permission]);
    }

    /**
     * Lève une erreur 403 si la permission est manquante.
     */
    public static function requirePermission(string $permission): void
    {
        if (!self::can($permission)) {
            http_response_code(403);
            $view = dirname(__DIR__) . '/Views/admin/errors/403.php';
            if (file_exists($view)) require $view;
            else echo '<h1>403 — Accès refusé</h1>';
            exit;
        }
    }

    /**
     * Retourne toutes les permissions disponibles avec leurs labels.
     */
    public static function allPermissions(): array
    {
        return [
            'users.view'      => 'Voir les utilisateurs',
            'users.create'    => 'Créer des utilisateurs',
            'users.edit'      => 'Modifier des utilisateurs',
            'users.delete'    => 'Supprimer des utilisateurs',
            'content.view'    => 'Voir le contenu CMS',
            'content.edit'    => 'Modifier le contenu CMS',
            'content.delete'  => 'Supprimer du contenu',
            'quiz.manage'     => 'Gérer les quiz',
            'offers.manage'   => 'Gérer les offres et candidatures',
            'settings.manage' => 'Gérer les paramètres',
            'audit.view'      => 'Voir les journaux d\'audit',
            'roles.manage'    => 'Gérer les rôles et permissions',
        ];
    }

    /**
     * Construit un tableau de permissions à partir d'un POST.
     */
    public static function buildPermissionsFromPost(array $post): array
    {
        $perms = [];
        foreach (array_keys(self::allPermissions()) as $key) {
            $perms[$key] = !empty($post['perm_' . str_replace('.', '_', $key)]);
        }
        return $perms;
    }
}
