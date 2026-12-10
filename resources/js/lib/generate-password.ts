/**
 * Genera una contraseña aleatoria que cumple la política del admin (REQ-02 IAM-05):
 * mínimo 12 caracteres con mayúsculas, minúsculas y números. Se usan 16 y un símbolo.
 * Usa crypto.getRandomValues (aleatorio seguro) y evita caracteres confusos (0/O, 1/l/I).
 */
const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
const LOWER = 'abcdefghijkmnopqrstuvwxyz';
const DIGITS = '23456789';
const SYMBOLS = '!@#$%*?-_';
const ALL = UPPER + LOWER + DIGITS + SYMBOLS;

const randomInt = (max: number): number => {
    // Rechazo para evitar sesgo de módulo.
    const limit = Math.floor(0x100000000 / max) * max;
    const buffer = new Uint32Array(1);
    do {
        crypto.getRandomValues(buffer);
    } while (buffer[0] >= limit);

    return buffer[0] % max;
};

const pick = (chars: string): string => chars[randomInt(chars.length)];

export function generatePassword(length = 16): string {
    const chars = [pick(UPPER), pick(LOWER), pick(DIGITS), pick(SYMBOLS)];

    while (chars.length < length) {
        chars.push(pick(ALL));
    }

    // Mezcla (Fisher-Yates) para que los obligatorios no queden siempre al inicio.
    for (let i = chars.length - 1; i > 0; i--) {
        const j = randomInt(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return chars.join('');
}
