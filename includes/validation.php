<?php
// Helper de validação de comprimento — usar em todos os controllers antes de INSERT/UPDATE

function validateMaxLength(array $data, array $limits): array {
    $errors = [];
    foreach ($limits as $field => $max) {
        if (isset($data[$field]) && mb_strlen($data[$field]) > $max) {
            $errors[] = "O campo '$field' excede o máximo de $max caracteres.";
        }
    }
    return $errors;
}
