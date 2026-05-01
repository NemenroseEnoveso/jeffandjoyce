// Envelope opening
document.addEventListener('DOMContentLoaded', function() {
    const envelopeContainer = document.getElementById('envelopeContainer');
    const envelopeFlap = document.getElementById('envelopeFlap');
    const invitationContainer = document.getElementById('invitationContainer');
    
    if (envelopeContainer && envelopeFlap) {
        envelopeContainer.addEventListener('click', function() {
            envelopeFlap.classList.add('open');
            
            setTimeout(() => {
                envelopeContainer.classList.add('hidden');
                invitationContainer.classList.add('revealed');
                
                setTimeout(() => {
                    initScrollAnimations();
                    initMap();
                }, 500);
            }, 800);
        });
    }
    
    function initScrollAnimations() {
        const sections = document.querySelectorAll('section');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });
        
        sections.forEach(section => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(20px)';
            section.style.transition = 'all 0.6s ease';
            observer.observe(section);
        });
    }
});

// Countdown Timer
const weddingDate = new Date('August 1, 2026 15:30:00').getTime();

function updateCountdown() {
    const now = new Date().getTime();
    const distance = weddingDate - now;
    
    const daysEl = document.getElementById('days');
    const hoursEl = document.getElementById('hours');
    const minutesEl = document.getElementById('minutes');
    const secondsEl = document.getElementById('seconds');
    
    if (!daysEl) return;
    
    if (distance < 0) {
        daysEl.textContent = '00';
        hoursEl.textContent = '00';
        minutesEl.textContent = '00';
        secondsEl.textContent = '00';
        return;
    }
    
    daysEl.textContent = String(Math.floor(distance / (1000 * 60 * 60 * 24))).padStart(2, '0');
    hoursEl.textContent = String(Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))).padStart(2, '0');
    minutesEl.textContent = String(Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60))).padStart(2, '0');
    secondsEl.textContent = String(Math.floor((distance % (1000 * 60)) / 1000)).padStart(2, '0');
}

setInterval(updateCountdown, 1000);
updateCountdown();

// Smooth scrolling
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Mobile navigation
const navToggle = document.getElementById('navToggle');
const navLinks = document.getElementById('navLinks');

if (navToggle) {
    navToggle.addEventListener('click', () => {
        navLinks.classList.toggle('active');
    });
}

// Map - Catbalogan, Samar, Philippines
function initMap() {
    const mapElement = document.getElementById('wedding-map');
    if (!mapElement) return;
    
    // Catbalogan, Samar, Philippines coordinates
    const venueCoords = [11.7756, 124.8865];
    
    const map = L.map('wedding-map').setView(venueCoords, 14);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a>'
    }).addTo(map);
    
    L.marker(venueCoords).addTo(map)
        .bindPopup('<b>YOLO Bayside Restaurant & Bar</b><br>Catbalogan, Samar, Philippines')
        .openPopup();
}

// Image Modal for Attire
function openImageModal(imageSrc, title) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const modalCaption = document.getElementById('modalCaption');
    
    if (modal && modalImage) {
        modalImage.src = imageSrc;
        if (modalCaption) modalCaption.textContent = title;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// RSVP Confirmation Modal Functions
function showConfirmModal(name) {
    const modal = document.getElementById('rsvpConfirmModal');
    const confirmNameSpan = document.getElementById('confirmName');
    
    if (modal && confirmNameSpan) {
        confirmNameSpan.textContent = name;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeConfirmModal() {
    const modal = document.getElementById('rsvpConfirmModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Close modals with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
        closeLightbox();
        closeConfirmModal();
    }
});

// Click outside modal to close
window.onclick = function(event) {
    const imageModal = document.getElementById('imageModal');
    const lightbox = document.getElementById('lightbox');
    const confirmModal = document.getElementById('rsvpConfirmModal');
    
    if (event.target === imageModal) {
        closeImageModal();
    }
    if (event.target === lightbox) {
        closeLightbox();
    }
    if (event.target === confirmModal) {
        closeConfirmModal();
    }
};

// RSVP Form AJAX submission with Modal
const rsvpForm = document.getElementById('rsvpForm');
const rsvpMessage = document.getElementById('rsvpMessage');

if (rsvpForm) {
    rsvpForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(rsvpForm);
        const submitBtn = document.querySelector('.rsvp-button');
        const originalText = submitBtn.textContent;
        const guestName = document.getElementById('name').value;
        
        submitBtn.textContent = 'Sending...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('submit_rsvp.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showConfirmModal(guestName);
                rsvpForm.reset();
            } else {
                rsvpMessage.innerHTML = `<div style="background: #ffebee; padding: 1rem; text-align: center; margin-bottom: 1rem; border: 1px solid #f44336; border-radius: 8px;">${result.message}</div>`;
                setTimeout(() => {
                    rsvpMessage.innerHTML = '';
                }, 5000);
            }
        } catch (error) {
            rsvpMessage.innerHTML = `<div style="background: #ffebee; padding: 1rem; text-align: center; margin-bottom: 1rem; border: 1px solid #f44336; border-radius: 8px;">An error occurred. Please try again.</div>`;
            setTimeout(() => {
                rsvpMessage.innerHTML = '';
            }, 5000);
        }
        
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

// Lightbox Gallery
let currentImageIndex = 0;
const galleryImages = [
    'https://placehold.co/600x400/f5f5f5/000000?text=Engagement',
    'https://placehold.co/600x400/f5f5f5/000000?text=Couple',
    'https://placehold.co/600x400/f5f5f5/000000?text=Love',
    'https://placehold.co/600x400/f5f5f5/000000?text=Save+Date'
];

function openLightbox(index) {
    currentImageIndex = index;
    const lightbox = document.getElementById('lightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    if (lightbox && lightboxImage) {
        lightboxImage.src = galleryImages[currentImageIndex];
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeLightbox() {
    const lightbox = document.getElementById('lightbox');
    if (lightbox) {
        lightbox.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

function changeImage(direction) {
    currentImageIndex += direction;
    if (currentImageIndex < 0) currentImageIndex = galleryImages.length - 1;
    if (currentImageIndex >= galleryImages.length) currentImageIndex = 0;
    const lightboxImage = document.getElementById('lightboxImage');
    if (lightboxImage) {
        lightboxImage.src = galleryImages[currentImageIndex];
    }
}

// Music Player with "Ito Lamang" song
let isPlaying = false;
let audio = null;
const musicBtn = document.getElementById('musicButton');

function createAudio() {
    audio = new Audio('assets/Project_Romeo - Ito Lamang (Lyrics).mp3');
    audio.volume = 0.4;
    audio.loop = true;
    
    audio.addEventListener('ended', function() {
        isPlaying = false;
        if (musicBtn) musicBtn.innerHTML = '<i class="fas fa-music"></i><span class="music-tooltip">Play "Ito Lamang"</span>';
    });
    
    audio.addEventListener('error', function(e) {
        console.log('Audio file not found. Please add the MP3 file to the assets folder.');
    });
}

if (musicBtn) {
    musicBtn.addEventListener('click', () => {
        if (!audio) {
            createAudio();
            setTimeout(() => {
                toggleMusic();
            }, 100);
        } else {
            toggleMusic();
        }
    });
}

function toggleMusic() {
    if (isPlaying) {
        audio.pause();
        isPlaying = false;
        if (musicBtn) musicBtn.innerHTML = '<i class="fas fa-music"></i><span class="music-tooltip">Play "Ito Lamang"</span>';
    } else {
        audio.play().then(() => {
            isPlaying = true;
            if (musicBtn) musicBtn.innerHTML = '<i class="fas fa-pause"></i><span class="music-tooltip">Now Playing: Ito Lamang</span>';
        }).catch(error => {
            console.log('Unable to play audio. User interaction may be required.');
        });
    }
}

// Pre-load audio on first user interaction
document.body.addEventListener('click', function initAudio() {
    if (!audio) {
        createAudio();
    }
    document.body.removeEventListener('click', initAudio);
}, { once: true });

// Print styles
const printStyles = document.createElement('style');
printStyles.textContent = `
    @media print {
        .envelope-container, .music-button, .nav-toggle, .nav-links, .social-links, .rsvp-confirm-modal, .image-modal, .lightbox {
            display: none !important;
        }
        .wedding-nav {
            display: none !important;
        }
        .invitation-container {
            margin: 0 !important;
            padding: 0 !important;
        }
        .attire-overlay {
            display: none !important;
        }
    }
`;
document.head.appendChild(printStyles);