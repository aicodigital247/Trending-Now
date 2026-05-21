/**
 * GlobeTrek Pathways - Creative Master Controller JS
 * Implements Theme Switching, Core UI Animations, and 
 * a Local Storage Mockup DB for Live Interactive Previews
 */

// Initialize Database in LocalStorage if vacant
const SEED_JOBS = [
  { id: 1, title: 'Registered General Nurse', country: 'United Kingdom', category: 'Healthcare', salary: '£2,800 - £3,500 / Month', slots: 15, desc: 'We are looking for registered general nurses to join top-tier NHS trust hospitals in London and Birmingham.' },
  { id: 2, title: 'Heavy Equipment Operator', country: 'Canada', category: 'Skilled Trades', salary: 'CAD $3,800 - $4,800 / Month', slots: 10, desc: 'Urgent requirement for skilled heavy equipment operators for infrastructure projects in Alberta.' },
  { id: 3, title: 'Hospitality Guest Relations Associate', country: 'Dubai', category: 'Hospitality', salary: 'AED 4,000 - 5,500 / Month', slots: 20, desc: 'Luxury 5-star resort hotel in Palm Jumeirah is hiring dynamic Guest Relations Officers.' },
  { id: 4, title: 'Structural Welder (Sub-Arc)', country: 'Australia', category: 'Skilled Trades', salary: 'AUD $4,500 - $6,000 / Month', slots: 8, desc: 'Top engineering heavy industry firm in Western Australia requires high-quality structural welders.' },
  { id: 5, title: 'IT Systems Administrator', country: 'United States', category: 'Technology', salary: 'USD $5,000 - $6,500 / Month', slots: 5, desc: 'Sponsorship available for experienced System Engineers to handle critical IT infrastructure in Austin, Texas.' }
];

const SEED_USERS = [
  { id: 1, name: 'Admin Officer', email: 'admin@globetrek.ph', password: 'Password123', role: 'admin', phone: '+639171234567' },
  { id: 2, name: 'Juan Dela Cruz', email: 'juan@gmail.com', password: 'Password123', role: 'client', phone: '+639189876543' },
  { id: 3, name: 'Maria Santos', email: 'maria@gmail.com', password: 'Password123', role: 'client', phone: '+639191112222' }
];

const SEED_APPLICATIONS = [
  {
    id: 1,
    user_id: 2,
    tracking_number: 'GT-2026-641920',
    job_id: 2,
    country: 'Canada',
    visa_category: 'Work Visa',
    status: 'Documentation',
    passport_no: 'P1234567A',
    current_step: 2,
    step_name: 'Document Processing',
    step_description: 'Your educational credentials and employment certificates are being gathered for labor validation.',
    submission_date: '2026-05-10',
    payments: [{ id: 101, amount: 15000, date: '2026-05-10', proof: 'proof1.jpg', status: 'Verified' }]
  },
  {
    id: 2,
    user_id: 3,
    tracking_number: 'GT-2026-958210',
    job_id: 1,
    country: 'United Kingdom',
    visa_category: 'Skilled Worker Visa',
    status: 'Visa Approved',
    passport_no: 'P9876543B',
    current_step: 4,
    step_name: 'Pre-Departure Orientation',
    step_description: 'Excellent news! Your UK visa sticker has been stamped. Preparing for guidance seminars.',
    submission_date: '2026-05-15',
    payments: [{ id: 102, amount: 25000, date: '2026-05-15', proof: 'proof2.jpg', status: 'Verified' }]
  }
];

function initializeMockDatabase() {
  if (!localStorage.getItem('gt_seeded')) {
    localStorage.setItem('gt_jobs', JSON.stringify(SEED_JOBS));
    localStorage.setItem('gt_users', JSON.stringify(SEED_USERS));
    localStorage.setItem('gt_applications', JSON.stringify(SEED_APPLICATIONS));
    localStorage.setItem('gt_seeded', 'true');
  }
}

// Global Core UI Handlers
document.addEventListener('DOMContentLoaded', () => {
  initializeMockDatabase();
  setupThemeEngine();
  setupStickyNavbar();
  triggerAnimatedCounters();
  highlightActiveNavigation();
  setupSearchAndFilters();
});

// 1. Light / Dark Theme Toggling
function setupThemeEngine() {
  const currentTheme = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', currentTheme);

  // Bind Switch Click listeners if existing
  const themeToggles = document.querySelectorAll('.theme-slider-switch');
  themeToggles.forEach(toggle => {
    toggle.addEventListener('click', () => {
      let active = document.documentElement.getAttribute('data-theme');
      let nextTheme = active === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', nextTheme);
      localStorage.setItem('theme', nextTheme);
    });
  });
}

// 2. Sticky Glass Header Styling
function setupStickyNavbar() {
  const navbar = document.querySelector('.luxury-navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    });
  }
}

// 3. Increment counters on entry viewport
function triggerAnimatedCounters() {
  const countElements = document.querySelectorAll('.stat-number-text');
  
  const options = {
    threshold: 0.5,
    rootMargin: '0px'
  };

  const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const target = entry.target;
        const targetValue = parseInt(target.getAttribute('data-count-target') || '0', 10);
        let start = 0;
        const duration = 1800; // ms
        const stepTime = Math.abs(Math.floor(duration / targetValue));
        
        const counter = setInterval(() => {
          start += 1;
          target.innerText = start + (target.getAttribute('data-count-suffix') || '');
          if (start >= targetValue) {
            target.innerText = targetValue + (target.getAttribute('data-count-suffix') || '');
            clearInterval(counter);
          }
        }, stepTime);
        observer.unobserve(target);
      }
    });
  }, options);

  countElements.forEach(el => observer.observe(el));
}

// 4. Highlight Nav Links on page change
function highlightActiveNavigation() {
  const currentPath = window.location.pathname.split('/').pop() || 'index.html';
  const navLinks = document.querySelectorAll('.nav-link, .app-nav-button');
  
  navLinks.forEach(link => {
    const href = link.getAttribute('href');
    if (href === currentPath || (currentPath === '' && href === 'index.html')) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

// 5. Shared Search and Job filtration algorithms
function setupSearchAndFilters() {
  const listItems = document.querySelectorAll('.job-listing-card-item');
  const searchBox = document.getElementById('jobSearchQuery');
  const countrySelector = document.getElementById('jobCountrySelector');
  const categorySelector = document.getElementById('jobCategorySelector');

  if (!listItems.length) return;

  function runFilters() {
    const query = searchBox ? searchBox.value.toLowerCase().trim() : '';
    const countryVal = countrySelector ? countrySelector.value : 'all';
    const categoryVal = categorySelector ? categorySelector.value : 'all';

    listItems.forEach(item => {
      const title = item.getAttribute('data-title').toLowerCase();
      const country = item.getAttribute('data-country');
      const category = item.getAttribute('data-category');

      const matchesQuery = title.includes(query);
      const matchesCountry = countryVal === 'all' || country === countryVal;
      const matchesCategory = categoryVal === 'all' || category === categoryVal;

      if (matchesQuery && matchesCountry && matchesCategory) {
        item.style.display = 'block';
      } else {
        item.style.display = 'none';
      }
    });
  }

  if (searchBox) searchBox.addEventListener('input', runFilters);
  if (countrySelector) countrySelector.addEventListener('change', runFilters);
  if (categorySelector) categorySelector.addEventListener('change', runFilters);
}

// Helper to check user status or login locally
function getLoggedInUser() {
  const sessionUser = sessionStorage.getItem('gt_current_user');
  if (sessionUser) {
    return JSON.parse(sessionUser);
  }
  return null;
}

function mockLogin(email, password) {
  const users = JSON.parse(localStorage.getItem('gt_users') || '[]');
  const match = users.find(u => u.email.toLowerCase() === email.toLowerCase() && u.password === password);
  if (match) {
    sessionStorage.setItem('gt_current_user', JSON.stringify(match));
    return match;
  }
  return null;
}

function mockLogout() {
  sessionStorage.removeItem('gt_current_user');
  window.location.href = '../login.html';
}

function generateLocalTracking() {
  return 'GT-' + new Date().getFullYear() + '-' + Math.floor(100000 + Math.random() * 900000);
}
