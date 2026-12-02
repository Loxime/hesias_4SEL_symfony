import 'bootstrap';
import { initSearch } from './search';
import { initPicturePreview, initReplies, revealHashTarget } from './topic';

document.addEventListener('DOMContentLoaded', () => {
    initSearch();
    initReplies();
    revealHashTarget();
    initPicturePreview();
});
