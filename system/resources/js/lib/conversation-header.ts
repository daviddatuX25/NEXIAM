export type HeaderOwner = 'workspace' | 'messages';

export type HeaderActionId =
    | 'refresh'
    | 'resolve'
    | 'reopen'
    | 'retry-state'
    | 'mark-displayed-read'
    | 'acknowledge-empty'
    | 'make-read-only'
    | 'close';

export type ConversationHeaderAction = {
    id: HeaderActionId;
    label: string;
    disabled: boolean;
    run: () => void | Promise<void>;
};

export type ConversationHeaderHandling = {
    label: string;
    open: boolean;
    disabled: boolean;
    run: () => void;
};

export type ConversationHeaderState = {
    key: string;
    status: string | null;
    available: boolean;
    actions: readonly ConversationHeaderAction[];
    handling: ConversationHeaderHandling | null;
};

export type ConversationHeaderProps = {
    headerOwner?: HeaderOwner;
    headerContextKey?: string;
    onHeaderStateChange?: (state: ConversationHeaderState) => void;
};
