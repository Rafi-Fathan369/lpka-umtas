import { initializeUploadGuards } from './upload-guard';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeUploadGuards);
} else {
    initializeUploadGuards();
}
document.addEventListener('livewire:navigated', initializeUploadGuards);
