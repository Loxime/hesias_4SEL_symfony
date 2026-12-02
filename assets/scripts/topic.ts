import { Collapse } from 'bootstrap';

/**
 * Topic page: "Répondre" buttons fill the hidden parent field of the answer form.
 */
export function initReplies(): void {
    const form = document.getElementById('comment-form-el') as HTMLFormElement | null;
    const parentInput = document.getElementById('comment-parent') as HTMLInputElement | null;
    const content = document.getElementById('comment-content') as HTMLTextAreaElement | null;
    const banner = document.getElementById('reply-banner');
    const author = document.getElementById('reply-to-author');
    const cancel = document.getElementById('reply-cancel');

    if (!form || !parentInput || !content || !banner || !author || !cancel) {
        return;
    }

    const setReply = (commentId: string | null): void => {
        const button = commentId
            ? document.querySelector<HTMLElement>(`[data-reply-to="${CSS.escape(commentId)}"]`)
            : null;

        if (!commentId || !button) {
            parentInput.value = '';
            banner.classList.add('d-none');
            return;
        }

        parentInput.value = commentId;
        author.textContent = button.dataset.replyAuthor ?? '';
        banner.classList.remove('d-none');
    };

    document.addEventListener('click', (event) => {
        const button = (event.target as HTMLElement).closest<HTMLElement>('[data-reply-to]');
        if (!button) {
            return;
        }
        setReply(button.dataset.replyTo ?? null);
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        content.focus({ preventScroll: true });
    });

    cancel.addEventListener('click', () => {
        setReply(null);
        content.focus();
    });

    // After a failed submit, the parent id is kept: restore the banner
    setReply(parentInput.value || null);
}

/**
 * When the URL targets a comment hidden in collapsed replies (e.g. #comment-42 after posting),
 * open every collapsed ancestor and scroll to it.
 */
export function revealHashTarget(): void {
    const id = window.location.hash.slice(1);
    const target = id ? document.getElementById(id) : null;
    if (!target) {
        return;
    }

    let node = target.parentElement?.closest<HTMLElement>('.collapse');
    while (node) {
        Collapse.getOrCreateInstance(node, { toggle: false }).show();
        document.querySelector(`[data-bs-target="#${CSS.escape(node.id)}"]`)?.classList.remove('collapsed');
        node = node.parentElement?.closest<HTMLElement>('.collapse') ?? null;
    }

    target.classList.add('is-highlighted');
    window.setTimeout(() => target.scrollIntoView({ block: 'center' }), 350);
}

/**
 * New topic form: live preview of the picture URL.
 */
export function initPicturePreview(): void {
    const input = document.getElementById('topic-form-picture') as HTMLInputElement | null;
    const preview = document.getElementById('topic-picture-preview');
    const img = preview?.querySelector('img');

    if (!input || !preview || !img) {
        return;
    }

    const update = (): void => {
        const value = input.value.trim();
        if (!/^https?:\/\/\S+$/i.test(value)) {
            preview.classList.add('d-none');
            return;
        }
        img.onload = () => preview.classList.remove('d-none');
        img.onerror = () => preview.classList.add('d-none');
        img.src = value;
    };

    input.addEventListener('change', update);
    input.addEventListener('blur', update);
    update();
}
