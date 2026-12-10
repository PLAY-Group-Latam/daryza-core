import { Input } from '@/components/ui/input';
import { useState } from 'react';

/**
 * Campo para un código de recuperación (formato xxxxxxxxxx-xxxxxxxxxx).
 * El guion es parte del código: se pega completo. Se quitan espacios y saltos
 * de línea que a veces se cuelan al copiar.
 */
export default function RecoveryCodeInput({
    name = 'recovery_code',
    autoFocus = true,
}: {
    name?: string;
    autoFocus?: boolean;
}) {
    const [value, setValue] = useState('');

    return (
        <div className="space-y-1.5">
            <Input
                name={name}
                type="text"
                value={value}
                onChange={(e) => setValue(e.target.value.replace(/\s+/g, ''))}
                placeholder="abcdefghij-klmnopqrst"
                autoComplete="off"
                autoCapitalize="off"
                autoCorrect="off"
                spellCheck={false}
                autoFocus={autoFocus}
                className="font-mono"
                required
            />
            <p className="text-xs text-muted-foreground">
                Pégalo completo, con el guion.
            </p>
        </div>
    );
}
