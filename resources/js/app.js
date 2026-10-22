import { initializeServicePortal } from './service-portal';
import { initializeReviewTabs } from './review-geometry';
import { initializeWhatsAppContact } from './whatsapp-contact';
import { initializeProposalIntake } from './proposal-workspace';
import { initializeServiceMedia } from './service-media';
import { initializeUploadGuards } from './upload-guard';
import { initializePublicNavigation } from './public-navigation';
import { initializePublicProfile } from './public-profile';
import { initializeDashboard } from './dashboard';
import { initializeDivisionReveals } from './public-divisions';
import { initializeManagement } from './management';
import { initializeProposalLpj } from './proposal-lpj';
import { initializeAdminNavigation } from './admin-navigation';
import { initializePremiumAdmin } from './premium-admin';
import { initializeAchievements } from './achievements';

function initializePage() {
    initializeAchievements();
    initializeReviewTabs();
    initializeWhatsAppContact();
    initializeProposalIntake();
    if (document.querySelector('[data-pdf-review]')) {
        import('./pdf-review').then(module => module.initializePdfReview());
    }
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
    initializePremiumAdmin();
    initializeDivisionReveals();
    initializeManagement();
    initializeProposalLpj();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePage);
} else {
    initializePage();
}
document.addEventListener('livewire:navigated', initializePage);
