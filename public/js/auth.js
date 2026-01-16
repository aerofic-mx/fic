document.addEventListener("DOMContentLoaded", function() {
    
    const signUpButton = document.getElementById('signUp');
    const signInButton = document.getElementById('signIn');
    const container = document.getElementById('container');

    // Escuchar clic en "Registrarse" (Panel Azul)
    signUpButton.addEventListener('click', () => {
        container.classList.add("right-panel-active");
    });

    // Escuchar clic en "Iniciar Sesión" (Panel Azul)
    signInButton.addEventListener('click', () => {
        container.classList.remove("right-panel-active");
    });

});