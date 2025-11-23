// ===============================================
// ANIMACIÓN DEL FLYER PROMOCIONAL
// ===============================================
$(document).ready(function(){
    // Detener animación al pasar el mouse sobre el flyer
    $('.flyer-promocional').hover(
        function() {
            // Al entrar el mouse: detener animación
            $(this).css('animation', 'none');
        },
        function() {
            // Al salir el mouse: reanudar animación
            $(this).css('animation', 'pulse-glow 1.5s ease-in-out infinite');
        }
    );
});
