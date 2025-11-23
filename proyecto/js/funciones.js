// ===============================================
// CONTADOR REGRESIVO PARA OFERTAS
// ===============================================
function iniciarContador() {
    // Establecer tiempo de finalización (24 horas desde ahora)
    const ahora = new Date().getTime();
    const tiempoFinal = ahora + (24 * 60 * 60 * 1000); // 24 horas en milisegundos
    
    // Actualizar el contador cada segundo
    const intervalo = setInterval(function() {
        const ahoraActual = new Date().getTime();
        const distancia = tiempoFinal - ahoraActual;
        
        // Calcular horas, minutos y segundos
        const horas = Math.floor((distancia % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutos = Math.floor((distancia % (1000 * 60 * 60)) / (1000 * 60));
        const segundos = Math.floor((distancia % (1000 * 60)) / 1000);
        
        // Mostrar con formato de dos dígitos
        document.getElementById('hours').textContent = horas.toString().padStart(2, '0');
        document.getElementById('minutes').textContent = minutos.toString().padStart(2, '0');
        document.getElementById('seconds').textContent = segundos.toString().padStart(2, '0');
        
        // Si el contador llega a cero
        if (distancia < 0) {
            clearInterval(intervalo);
            document.getElementById('countdown').innerHTML = '¡OFERTA FINALIZADA!';
        }
    }, 1000);
}

// ===============================================
// BOTÓN VOLVER ARRIBA
// ===============================================
function inicializarBotonVolverArriba() {
    const btnVolverArriba = document.getElementById('btn-volver-arriba');
    
    // Mostrar/ocultar botón según scroll
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            btnVolverArriba.classList.add('mostrar');
        } else {
            btnVolverArriba.classList.remove('mostrar');
        }
    });
    
    // Función de scroll suave al hacer clic
    btnVolverArriba.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// ===============================================
// SCROLL SUAVE PARA ENLACES
// ===============================================
function inicializarScrollSuave() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#' && document.querySelector(href)) {
                e.preventDefault();
                document.querySelector(href).scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
}

// ===============================================
// INICIALIZAR TODO AL CARGAR LA PÁGINA
// ===============================================
document.addEventListener('DOMContentLoaded', function() {
    iniciarContador();
    inicializarBotonVolverArriba();
    inicializarScrollSuave();
});
