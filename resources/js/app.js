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
import { initializeHomeGreeting } from './home-greeting';
import { initializeAiAssistant } from './ai-assistant';
import { initializeAiWidget } from './ai-widget';

function initializePage() {
    initializeAiAssistant();
    initializeAiWidget();
    if (document.querySelector('[data-pdf-review]')) {
        import('./document-review').then(module => module.initializeDocumentReview()).catch(() => {
            const status = document.querySelector('[data-pdf-status]');
            if (status) status.textContent = 'Pembaca PDF belum dapat dimuat. Dokumen asli tetap dapat diunduh.';
        });
    }
    if (document.querySelector('[data-analytics-dashboard]')) {
        import('./dashboard-analytics').then(module => module.initializeDashboardAnalytics()).catch(() => {
            const status = document.querySelector('[data-analytics-feedback]');
            if (status) status.textContent = 'Grafik belum dapat dimuat. Nilai tetap tersedia pada tabel data grafik.';
        });
    }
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
    initializeHomeGreeting();
    initializeManagement();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePage);
} else {
    initializePage();
}
document.addEventListener('livewire:navigated', initializePage);
