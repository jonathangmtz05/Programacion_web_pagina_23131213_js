// Validaciones del lado del cliente para formularios principales
// - 3 usos del DOM demostrados:
//   1) Crear elementos dinámicamente (contenedor de errores)
//   2) Mostrar/Ocultar clases para estados de error
//   3) Actualizar atributos/texto (deshabilitar botón, cambiar texto)

(function(){
    'use strict';

    const patterns = {
        nombre: /^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]{2,100}$/, // letras y espacios
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, // formato simple de email
        password: /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/ // 8+, may, min, nro
    };

    function createErrorContainer(form){
        let container = form.querySelector('.validation-errors');
        if(container) return container;
        container = document.createElement('div');
        container.className = 'validation-errors';
        container.style.background = '#fff4f0';
        container.style.border = '1px solid #f5c2c2';
        container.style.padding = '0.8rem';
        container.style.marginBottom = '1rem';
        container.style.borderRadius = '6px';
        container.style.color = '#a94442';
        form.insertBefore(container, form.firstChild);
        return container;
    }

    function showErrors(form, errors){
        const container = createErrorContainer(form);
        container.innerHTML = '';
        const ul = document.createElement('ul');
        ul.style.margin = '0';
        ul.style.paddingLeft = '1.2rem';
        errors.forEach(err => {
            const li = document.createElement('li');
            li.textContent = err;
            ul.appendChild(li);
        });
        container.appendChild(ul);
        // añadir clase de error al form para estilos si se desea
        form.classList.add('has-validation-errors');
    }

    function clearErrors(form){
        const container = form.querySelector('.validation-errors');
        if(container) container.remove();
        form.classList.remove('has-validation-errors');
    }

    // Validadores por formulario
    function validateRegistrar(form){
        const nombre = form.querySelector('#nombre');
        const email = form.querySelector('#email');
        const password = form.querySelector('#password');
        const errors = [];

        if(!nombre || !patterns.nombre.test(nombre.value.trim())){
            errors.push('Nombre inválido: usa sólo letras y espacios (mín. 2 caracteres).');
            if(nombre) nombre.classList.add('input-error');
        } else if(nombre) nombre.classList.remove('input-error');

        if(!email || !patterns.email.test(email.value.trim())){
            errors.push('Correo electrónico inválido.');
            if(email) email.classList.add('input-error');
        } else if(email) email.classList.remove('input-error');

        if(!password || !patterns.password.test(password.value)){
            errors.push('Contraseña insegura: mínimo 8 caracteres, una mayúscula, una minúscula y un número.');
            if(password) password.classList.add('input-error');
        } else if(password) password.classList.remove('input-error');

        return errors;
    }

    function validateLogin(form){
        const email = form.querySelector('#email');
        const password = form.querySelector('#password');
        const errors = [];
        if(!email || !patterns.email.test(email.value.trim())){
            errors.push('Ingrese un correo válido.');
            if(email) email.classList.add('input-error');
        } else if(email) email.classList.remove('input-error');

        if(!password || password.value.trim().length === 0){
            errors.push('Ingrese la contraseña.');
            if(password) password.classList.add('input-error');
        } else if(password) password.classList.remove('input-error');

        return errors;
    }

    function validateSugerencias(form){
        const nombre = form.querySelector('#nombre');
        const email = form.querySelector('#email');
        const comentario = form.querySelector('#comentario');
        const errors = [];

        if(!nombre || nombre.value.trim().length < 2){
            errors.push('Nombre muy corto.');
            if(nombre) nombre.classList.add('input-error');
        } else if(nombre) nombre.classList.remove('input-error');

        if(!email || !patterns.email.test(email.value.trim())){
            errors.push('Correo inválido.');
            if(email) email.classList.add('input-error');
        } else if(email) email.classList.remove('input-error');

        if(!comentario || comentario.value.trim().length < 10){
            errors.push('El comentario debe tener al menos 10 caracteres.');
            if(comentario) comentario.classList.add('input-error');
        } else if(comentario) comentario.classList.remove('input-error');

        return errors;
    }

    // Atachar validaciones a los formularios existentes
    document.addEventListener('DOMContentLoaded', function(){
        // Registrar
        const formRegistrar = document.getElementById('form-registrar');
        if(formRegistrar){
            formRegistrar.addEventListener('submit', function(e){
                clearErrors(formRegistrar);
                const errors = validateRegistrar(formRegistrar);
                const submitBtn = formRegistrar.querySelector('button[type="submit"]');
                if(errors.length > 0){
                    e.preventDefault();
                    showErrors(formRegistrar, errors);
                    if(submitBtn){ submitBtn.disabled = true; submitBtn.textContent = 'Corrige los errores'; }
                    setTimeout(()=>{ if(submitBtn){ submitBtn.disabled = false; submitBtn.textContent = 'Crear Cuenta'; } }, 1800);
                }
            });
            // Validación en tiempo real (DOM use: actualizar clase, mostrar/ocultar errores pequeños)
            formRegistrar.querySelectorAll('input').forEach(input => {
                input.addEventListener('input', function(){
                    clearErrors(formRegistrar);
                });
            });
        }

        // Login (página de login)
        const formLoginPage = document.getElementById('form-login-page');
        if(formLoginPage){
            formLoginPage.addEventListener('submit', function(e){
                clearErrors(formLoginPage);
                const errors = validateLogin(formLoginPage);
                if(errors.length > 0){
                    e.preventDefault();
                    showErrors(formLoginPage, errors);
                }
            });
        }

        // Login modal en index.html (si existe)
        const formLoginModal = document.getElementById('form-login');
        if(formLoginModal){
            formLoginModal.addEventListener('submit', function(e){
                clearErrors(formLoginModal);
                const errors = validateLogin(formLoginModal);
                if(errors.length > 0){
                    e.preventDefault();
                    showErrors(formLoginModal, errors);
                }
            });
        }

        // Formulario de sugerencias
        const formSugerencias = document.querySelector('.form-sugerencias');
        if(formSugerencias){
            formSugerencias.addEventListener('submit', function(e){
                clearErrors(formSugerencias);
                const errors = validateSugerencias(formSugerencias);
                if(errors.length > 0){
                    e.preventDefault();
                    showErrors(formSugerencias, errors);
                } else {
                    // pequeño uso del DOM: reemplazar contenido del formulario con mensaje de éxito
                    e.preventDefault();
                    const success = document.createElement('p');
                    success.style.color = '#00695c';
                    success.style.fontWeight = '700';
                    success.textContent = '¡Gracias por tu comentario! Lo recibimos correctamente.';
                    formSugerencias.innerHTML = '';
                    formSugerencias.appendChild(success);
                }
            });
        }
    });

})();
