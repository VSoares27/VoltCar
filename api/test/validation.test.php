<?php

function isValidLapTime(string $lapTime): bool {
    return preg_match('/^\d{2}:\d{2}\.\d{3}$/', $lapTime) === 1;
}

function isValidCompound(string $compound): bool {
    return in_array($compound, ['Soft', 'Medium', 'Hard', 'Wet'], true);
}

// Teste 1: Formato válido de tempo de volta
if (!isValidLapTime('01:31.420')) {
    fwrite(STDERR, "FALHA: 01:31.420 deveria ser aceito.\n");
    exit(1);
}

// Teste 2: Formato inválido de tempo de volta
if (isValidLapTime('91.420') || isValidLapTime('01:31')) {
    fwrite(STDERR, "FALHA: formatos inválidos deveriam ser rejeitados.\n");
    exit(1);
}

// Teste 3: Validação de compostos permitidos
if (!isValidCompound('Soft') || isValidCompound('Ultrasoft')) {
    fwrite(STDERR, "FALHA: validação de composto incorreta.\n");
    exit(1);
}

echo "Todos os testes unitários do backend passaram!\n";