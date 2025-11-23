// ===============================================
// CONFIGURACIÓN DEL CARRUSEL DE NOVEDADES
// ===============================================
$(document).ready(function(){
    // Inicializar el carrusel de novedades con Slick Carousel
    $('.carrusel-novedades').slick({
        dots: false,             // Sin puntos de navegación
        infinite: true,          // Loop infinito
        speed: 300,              // Velocidad de transición (ms)
        slidesToShow: 4,         // Mostrar 4 productos a la vez
        slidesToScroll: 1,       // Desplazar 1 producto
        autoplay: true,          // Auto-reproducción
        autoplaySpeed: 1500,     // Tiempo entre desplazamientos (ms)
        pauseOnHover: true,      // Pausar al pasar el mouse
        arrows: true,            // Mostrar flechas de navegación
        responsive: [
            {
                breakpoint: 1024,
                settings: {
                    slidesToShow: 3  // 3 productos en tablets
                }
            },
            {
                breakpoint: 768,
                settings: {
                    slidesToShow: 2,  // 2 productos en móviles
                    arrows: false     // Sin flechas en móviles
                }
            },
            {
                breakpoint: 480,
                settings: {
                    slidesToShow: 1,  // 1 producto en móviles pequeños
                    arrows: false
                }
            }
        ]
    });
});
