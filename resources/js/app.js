import { initializeServicePortal } from './service-portal';
import { initializeWhatsAppContact } from './whatsapp-contact';
import { initializeServiceMedia } from './service-media';
import { initializeUploadGuards } from './upload-guard';
import { initializePublicNavigation } from './public-navigation';
import { initializePublicProfile } from './public-profile';
import { initializeDashboard } from './dashboard';
import { initializeDivisionReveals, initializeDivisionNavigation } from './public-divisions';
import { initializeManagement } from './management';
import { initializeAdminNavigation } from './admin-navigation';
import { initializePremiumAdmin } from './premium-admin';
import { initializeServiceMethods } from './service-methods';
import { initializeAchievements } from './achievements';
import { initializePublicAchievements } from './public-achievements';

function initializePage() {
    initializeAchievements();
    initializeWhatsAppContact();
    if (document.querySelector('[data-account-settings]')) {
        document.documentElement.classList.remove('dark');
        document.documentElement.style.colorScheme = 'light';
    }
    initializeServicePortal();
    initializeServiceMedia();
    initializeUploadGuards();
    initializePublicNavigation();
    initializePublicProfile();
    initializeDashboard();
    initializeAdminNavigation();
    initializeServiceMethods();
    initializePremiumAdmin();
    initializeDivisionReveals();
    initializeDivisionNavigation();
    initializePublicAchievements();
    initializeManagement();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePage);
} else {
    initializePage();
}
document.addEventListener('livewire:navigated', initializePage);
