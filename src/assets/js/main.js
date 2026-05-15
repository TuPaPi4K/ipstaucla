console.log("🦷 Sistema Odontológico IPSTAUCLA cargado correctamente");


document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.navbar a');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.style.color = '#007bff'; 
        }
    });
});