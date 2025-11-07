// Campus animation script
document.addEventListener('DOMContentLoaded', function() {
    // Add floating animation to campus logos
    const campusLogos = document.querySelectorAll('.campus-logo-placeholder');
    
    campusLogos.forEach((logo, index) => {
        // Add delay to each logo for staggered animation
        logo.style.animationDelay = `${index * 0.2}s`;
        
        // Add hover effect
        logo.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        logo.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Add animation to campus cards when they come into view
    const campusCards = document.querySelectorAll('.campus-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, {
        threshold: 0.1
    });
    
    campusCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(card);
    });
});