<?php

function isValidLapTime(string $lapTime): bool {
    return preg_match('/^\d{2}:\d{2}\.\d{3}$/', $lapTime) === 1;
}

function isValidCompound(string $compound): bool {
    return in_array($compound, ['Soft', 'Medium', 'Hard', 'Wet'], true);
}

if (!isValidLapTime('01:31.420')) {
    fwrite(STDERR, "FALHA: 01:31.420 deveria ser aceito.\n");
    exit(1);
}

if (isValidLapTime('91.420') || isValidLapTime('01:31')) {
    fwrite(STDERR, "FALHA: formatos inválidos deveriam ser rejeitados.\n");
    exit(1);
}

if (!isValidCompound('Soft') || isValidCompound('Ultrasoft')) {
    fwrite(STDERR, "FALHA: validação de composto incorreta.\n");
    exit(1);
}

echo "Todos os testes unitários do backend VoltCar passaram!\n";