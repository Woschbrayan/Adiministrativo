<?php

namespace Core;

if (!defined('C8L6K7E')) {
    header("Location: /");
    die("Erro: Página não encontrada<br>");
}

/**
 * Leitura e proteção dos formulários.
 */
class Form
{
    /**
     * Recebe somente os campos esperados. Outros campos enviados são ignorados.
     */
    public static function read(array $fields): array|null
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return null;
        }
        return array_filter(array_intersect_key($_POST, array_flip($fields)), 'is_string');
    }

    /** Campo oculto que prova que o formulário saiu deste sistema. */
    public static function token(): string
    {
        $_SESSION['token'] ??= bin2hex(random_bytes(32));
        return "<input type='hidden' name='token' value='{$_SESSION['token']}'>";
    }

    /** Recusa qualquer envio sem o campo de token(). */
    public static function verify(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $token = $_POST['token'] ?? '';
        if ((!is_string($token)) or (empty($_SESSION['token'])) or (!hash_equals($_SESSION['token'], $token))) {
            $_SESSION['msg'] = "<p class='alert-danger'>Erro: O formulário expirou, tente novamente!</p>";
            header("Location: " . URLADM);
            exit;
        }
    }

    /** Apagar altera dados, por isso é um formulário e não um link. */
    public static function deleteButton(string $route, int|string $id, string $class = ''): string
    {
        return "<form method='POST' class='form-delete' action='" . URLADM . "$route/index/" . (int) $id . "' onsubmit='return confirm(\"Tem certeza que deseja excluir este registro?\")'>"
            . self::token() . "<button type='submit' class='$class'>Apagar</button></form>";
    }
}
