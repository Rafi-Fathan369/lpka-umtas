import { initializeUploadGuards } from './upload-guard';
import { initializePublicNavigation } from './public-navigation';
import { initializeDashboard } from './dashboard';

function initializePage() {
    initializeUploadGuards();
    initializePublicNavigation();
    initializeDashboard();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePage);
} else {
    initializePage();
}
document.addEventListener('livewire:navigated', initializePage);
