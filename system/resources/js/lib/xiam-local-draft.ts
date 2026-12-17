import { clearDraft, loadDraft, saveDraft } from './draft-storage';

export type XiamDraftKey = {
    version: 1;
    id: string;
    key: string;
    expires_at: string;
};

type EncryptedDraft = {
    version: 1;
    iv: string;
    ciphertext: string;
};

const FORM_ID = 'xiam-composer';
const TTL_MS = 15 * 60 * 1000;
const MAX_TEXT_LENGTH = 4000;
const encoder = new TextEncoder();
const decoder = new TextDecoder('utf-8', { fatal: true });

export function clearXiamLocalDraft(): void {
    clearDraft(FORM_ID);
}

function isBoundedDraftText(text: unknown): text is string {
    if (typeof text !== 'string') return false;
    let characters = 0;
    for (const _character of text) {
        if (++characters > MAX_TEXT_LENGTH) return false;
    }
    return true;
}

function encodeBase64(bytes: Uint8Array): string {
    let binary = '';
    for (const byte of bytes) {
        binary += String.fromCharCode(byte);
    }
    return btoa(binary);
}

function decodeBase64(value: string): Uint8Array<ArrayBuffer> | null {
    if (
        !/^(?:[A-Za-z0-9+/]{4})*(?:[A-Za-z0-9+/]{2}==|[A-Za-z0-9+/]{3}=)?$/.test(
            value,
        )
    ) {
        return null;
    }

    try {
        const binary = atob(value);
        const bytes = Uint8Array.from(binary, (character) =>
            character.charCodeAt(0),
        );
        return encodeBase64(bytes) === value ? bytes : null;
    } catch {
        return null;
    }
}

function isEncryptedDraft(value: unknown): value is EncryptedDraft {
    if (value === null || typeof value !== 'object') {
        return false;
    }

    const draft = value as Partial<EncryptedDraft>;
    return (
        Object.keys(draft).length === 3 &&
        Object.hasOwn(draft, 'version') &&
        Object.hasOwn(draft, 'iv') &&
        Object.hasOwn(draft, 'ciphertext') &&
        draft.version === 1 &&
        typeof draft.iv === 'string' &&
        typeof draft.ciphertext === 'string' &&
        draft.ciphertext.length <= 21400 &&
        decodeBase64(draft.iv)?.byteLength === 12 &&
        decodeBase64(draft.ciphertext) !== null
    );
}

function isValidKey(key: XiamDraftKey): boolean {
    return (
        key?.version === 1 &&
        typeof key.id === 'string' &&
        key.id.length > 0 &&
        typeof key.key === 'string' &&
        decodeBase64(key.key)?.byteLength === 32 &&
        typeof key.expires_at === 'string' &&
        Number.isFinite(Date.parse(key.expires_at)) &&
        Date.parse(key.expires_at) > Date.now()
    );
}

export function createXiamLocalDraft(
    key: XiamDraftKey,
    scope: string,
): {
    load(): Promise<string | null>;
    save(text: string): Promise<boolean>;
    clear(): void;
    dispose(): void;
} {
    const context = { scope, key_id: key.id };
    let generation = 0;
    let saveQueue: Promise<void> = Promise.resolve();
    let importedKey: Promise<CryptoKey> | null = null;

    const clear = (): void => {
        generation += 1;
        clearDraft(FORM_ID);
    };

    const getCryptoKey = (): Promise<CryptoKey> => {
        if (!importedKey) {
            const subtle = globalThis.crypto?.subtle;
            const rawKey = decodeBase64(key.key);
            if (!subtle || !rawKey) {
                return Promise.reject(
                    new Error('Draft encryption unavailable'),
                );
            }
            importedKey = subtle.importKey(
                'raw',
                rawKey,
                { name: 'AES-GCM' },
                false,
                ['encrypt', 'decrypt'],
            );
        }
        return importedKey;
    };

    return {
        async load(): Promise<string | null> {
            const currentGeneration = generation;
            if (!isValidKey(key) || !scope) {
                clearDraft(FORM_ID);
                return null;
            }

            const draft = loadDraft<unknown>(FORM_ID, context);
            if (draft === null) {
                clearDraft(FORM_ID);
                return null;
            }
            if (!isEncryptedDraft(draft)) {
                clearDraft(FORM_ID);
                return null;
            }

            try {
                const subtle = globalThis.crypto?.subtle;
                if (!subtle || Date.parse(key.expires_at) <= Date.now()) {
                    clearDraft(FORM_ID);
                    return null;
                }
                const cryptoKey = await getCryptoKey();
                const iv = decodeBase64(draft.iv);
                const ciphertext = decodeBase64(draft.ciphertext);
                if (!iv || !ciphertext) {
                    clearDraft(FORM_ID);
                    return null;
                }
                const plaintext = await subtle.decrypt(
                    { name: 'AES-GCM', iv },
                    cryptoKey,
                    ciphertext,
                );
                if (
                    currentGeneration !== generation ||
                    Date.parse(key.expires_at) <= Date.now()
                ) {
                    return null;
                }
                const text = decoder.decode(plaintext);
                if (!isBoundedDraftText(text)) {
                    clearDraft(FORM_ID);
                    return null;
                }
                return text;
            } catch {
                if (currentGeneration === generation) {
                    clearDraft(FORM_ID);
                }
                return null;
            }
        },
        save(text: string): Promise<boolean> {
            const currentGeneration = generation;
            if (!isBoundedDraftText(text) || !scope || !isValidKey(key)) {
                return Promise.resolve(false);
            }

            const operation = saveQueue.then(async () => {
                if (currentGeneration !== generation) {
                    return false;
                }
                try {
                    const subtle = globalThis.crypto?.subtle;
                    if (!subtle || Date.parse(key.expires_at) <= Date.now()) {
                        return false;
                    }
                    const cryptoKey = await getCryptoKey();
                    const iv = globalThis.crypto.getRandomValues(
                        new Uint8Array(12),
                    );
                    const ciphertext = await subtle.encrypt(
                        { name: 'AES-GCM', iv },
                        cryptoKey,
                        encoder.encode(text),
                    );
                    if (
                        currentGeneration !== generation ||
                        Date.parse(key.expires_at) <= Date.now()
                    ) {
                        return false;
                    }
                    const ttlMs = Math.min(
                        TTL_MS,
                        Date.parse(key.expires_at) - Date.now(),
                    );
                    if (ttlMs <= 0) {
                        return false;
                    }
                    return saveDraft(
                        FORM_ID,
                        context,
                        {
                            version: 1,
                            iv: encodeBase64(iv),
                            ciphertext: encodeBase64(
                                new Uint8Array(ciphertext),
                            ),
                        },
                        ttlMs,
                    );
                } catch {
                    return false;
                }
            });
            saveQueue = operation.then(
                () => undefined,
                () => undefined,
            );
            return operation;
        },
        clear,
        dispose(): void {
            generation += 1;
        },
    };
}
