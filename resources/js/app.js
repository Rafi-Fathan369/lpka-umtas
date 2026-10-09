import { initializeUploadGuards } from './upload-guard';
import { initializePublicNavigation } from './public-navigation';

function initializePage() {
    initializeUploadGuards();
    initializePublicNavigation();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePage);
} else {
    initializePage();
}
document.addEventListener('livewire:navigated', initializePage);
