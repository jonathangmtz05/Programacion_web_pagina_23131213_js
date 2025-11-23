// ===============================================
// CONFIGURACIÓN DEL SLIDER PRINCIPAL
// ===============================================
$(document).ready(function(){
    // Inicializar el slider principal con Slick Carousel
    $('.slider-jquery').slick({
        dots: true,              // Mostrar puntos de navegación
        infinite: true,          // Loop infinito
        speed: 300,              // Velocidad de transición (ms)
        slidesToShow: 1,         // Mostrar 1 slide a la vez
        slidesToScroll: 1,       // Desplazar 1 slide
        autoplay: true,          // Auto-reproducción
        autoplaySpeed: 1500,     // Tiempo entre slides (ms)
        fade: true,              // Efecto fade
        cssEase: 'linear',       // Transición lineal
        pauseOnHover: true,      // Pausar al pasar el mouse
        arrows: true,            // Mostrar flechas de navegación
        responsive: [
            {
                breakpoint: 768,
                settings: {
                    arrows: false  // Ocultar flechas en móviles
                }
            }
        ]
    });
});
