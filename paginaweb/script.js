// ============================================
// JAVASCRIPT - IE JOSÉ LEONARDO ORTIZ
// Nuevo diseño con navegación SPA
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('🎓 IE José Leonardo Ortiz - Página cargada');
    
    // Limpiar URL para evitar reenvío de formularios
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.pathname + window.location.hash);
    }
    
    // Prevenir reenvío de formulario al usar botón atrás
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    
    // ============================================
    // NAVEGACIÓN SPA (Single Page Application)
    // ============================================
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('.section');
    
    // Función para cambiar de sección
    function showSection(sectionId) {
        // Ocultar todas las secciones
        sections.forEach(section => {
            section.classList.remove('active');
        });
        
        // Mostrar la sección seleccionada
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.classList.add('active');
        }
        
        // Actualizar enlaces activos
        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('data-section') === sectionId) {
                link.classList.add('active');
            }
        });
        
        // Scroll al inicio
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    
    // Event listeners para navegación
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const sectionId = link.getAttribute('data-section');
            showSection(sectionId);
            
            // Cerrar menú móvil si está abierto
            if (hamburger && navMenu) {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });
    });
    
    // Event listener para botón CTA
    const ctaButtons = document.querySelectorAll('[data-section]');
    ctaButtons.forEach(btn => {
        if (!btn.classList.contains('nav-link')) {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const sectionId = btn.getAttribute('data-section');
                showSection(sectionId);
            });
        }
    });
    
    // Event listener para logo clickeable
    const logoLink = document.querySelector('.logo-link');
    if (logoLink) {
        logoLink.addEventListener('click', (e) => {
            e.preventDefault();
            showSection('inicio');
        });
    }
    
    // ============================================
    // CARRUSEL DE IMÁGENES (SOLO EN INICIO)
    // ============================================
    const carouselSlides = document.querySelectorAll('.carousel-slide');
    const carouselPrev = document.querySelector('.carousel-control.prev');
    const carouselNext = document.querySelector('.carousel-control.next');
    const indicators = document.querySelectorAll('.indicator');
    
    let currentSlide = 0;
    let carouselInterval;
    
    function showSlide(index) {
        // Ocultar todas las slides
        carouselSlides.forEach(slide => {
            slide.classList.remove('active');
        });
        
        // Desactivar todos los indicadores
        indicators.forEach(indicator => {
            indicator.classList.remove('active');
        });
        
        // Mostrar slide actual
        if (carouselSlides[index]) {
            carouselSlides[index].classList.add('active');
        }
        
        // Activar indicador actual
        if (indicators[index]) {
            indicators[index].classList.add('active');
        }
    }
    
    function nextSlide() {
        currentSlide = (currentSlide + 1) % carouselSlides.length;
        showSlide(currentSlide);
    }
    
    function prevSlide() {
        currentSlide = (currentSlide - 1 + carouselSlides.length) % carouselSlides.length;
        showSlide(currentSlide);
    }
    
    // Auto-play del carrusel
    function startCarousel() {
        carouselInterval = setInterval(nextSlide, 8000); // Cambia cada 8 segundos (más lento)
    }
    
    function stopCarousel() {
        clearInterval(carouselInterval);
    }
    
    // Event listeners para controles
    if (carouselNext) {
        carouselNext.addEventListener('click', () => {
            nextSlide();
            stopCarousel();
            startCarousel(); // Reiniciar el auto-play
        });
    }
    
    if (carouselPrev) {
        carouselPrev.addEventListener('click', () => {
            prevSlide();
            stopCarousel();
            startCarousel(); // Reiniciar el auto-play
        });
    }
    
    // Event listeners para indicadores
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            currentSlide = index;
            showSlide(currentSlide);
            stopCarousel();
            startCarousel(); // Reiniciar el auto-play
        });
    });
    
    // Pausar carrusel al pasar el mouse
    const carouselContainer = document.querySelector('.carousel-container');
    if (carouselContainer) {
        carouselContainer.addEventListener('mouseenter', stopCarousel);
        carouselContainer.addEventListener('mouseleave', startCarousel);
    }
    
    // Iniciar carrusel
    if (carouselSlides.length > 0) {
        startCarousel();
    }
    
    // Detener carrusel cuando se cambia de sección
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            stopCarousel();
            // Reiniciar carrusel si volvemos a inicio
            const sectionId = link.getAttribute('data-section');
            if (sectionId === 'inicio') {
                setTimeout(() => {
                    currentSlide = 0;
                    showSlide(currentSlide);
                    startCarousel();
                }, 100);
            }
        });
    });
    
    // ============================================
    // MENÚ MÓVIL (HAMBURGER)
    // ============================================
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }
    
    // ============================================
    // LIGHTBOX PARA GALERÍA
    // ============================================
    const galleryItems = document.querySelectorAll('.gallery-item');
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxClose = document.querySelector('.lightbox-close');
    const lightboxPrev = document.querySelector('.lightbox-prev');
    const lightboxNext = document.querySelector('.lightbox-next');
    
    let currentImageIndex = 0;
    const galleryImages = Array.from(galleryItems).map(item => item.getAttribute('data-image'));
    
    // Abrir lightbox
    galleryItems.forEach((item, index) => {
        item.addEventListener('click', () => {
            currentImageIndex = index;
            showLightboxImage(currentImageIndex);
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Cerrar lightbox
    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }
    
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) {
            closeLightbox();
        }
    });
    
    function closeLightbox() {
        lightbox.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
    
    // Navegación en lightbox
    if (lightboxPrev) {
        lightboxPrev.addEventListener('click', () => {
            currentImageIndex = (currentImageIndex - 1 + galleryImages.length) % galleryImages.length;
            showLightboxImage(currentImageIndex);
        });
    }
    
    if (lightboxNext) {
        lightboxNext.addEventListener('click', () => {
            currentImageIndex = (currentImageIndex + 1) % galleryImages.length;
            showLightboxImage(currentImageIndex);
        });
    }
    
    function showLightboxImage(index) {
        lightboxImg.src = galleryImages[index];
    }
    
    // Cerrar con tecla ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && lightbox.classList.contains('active')) {
            closeLightbox();
        }
        if (lightbox.classList.contains('active')) {
            if (e.key === 'ArrowLeft') {
                lightboxPrev.click();
            }
            if (e.key === 'ArrowRight') {
                lightboxNext.click();
            }
        }
    });
    
    // ============================================
    // FORMULARIO DE CONSULTAS CON EMAILJS
    // ============================================
    const consultaForm = document.getElementById('consultaForm');
    const formMessage = document.getElementById('formMessage');
    
    // Inicializar EmailJS
    emailjs.init("lYjNwYMqcyrtSGxSL"); // Reemplazar con tu Public Key
    
    if (consultaForm) {
        consultaForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Obtener el botón de envío
            const submitBtn = consultaForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Deshabilitar botón y mostrar mensaje de carga
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
            formMessage.className = 'form-message loading';
            formMessage.textContent = 'Enviando tu consulta...';
            
            try {
                // Obtener datos del formulario
                const formData = new FormData(consultaForm);
                const templateParams = {
                    nombre: formData.get('nombre'),
                    email: formData.get('email'),
                    telefono: formData.get('telefono'),
                    ciudad: formData.get('ciudad') || 'No especificada',
                    tipo_consulta: formData.get('tipo_consulta'),
                    mensaje: formData.get('mensaje'),
                    fecha: new Date().toLocaleString('es-PE')
                };
                
                // Enviar email usando EmailJS
                const response = await emailjs.send(
                    'service_ewmbhvr',    // Reemplazar con tu Service ID
                    'template_78faudh',   // Reemplazar con tu Template ID
                    templateParams
                );
                
                if (response.status === 200) {
                    // Éxito
                    formMessage.className = 'form-message success';
                    formMessage.innerHTML = '<i class="fas fa-check-circle"></i> ¡Consulta enviada exitosamente! Te contactaremos pronto.';
                    consultaForm.reset();
                    
                    // Redireccionar después de 2 segundos para evitar reenvío
                    setTimeout(() => {
                        window.location.href = window.location.pathname + '#contacto';
                    }, 2000);
                } else {
                    throw new Error('Error en el envío');
                }
                
            } catch (error) {
                // Error
                console.error('Error:', error);
                formMessage.className = 'form-message error';
                formMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> Hubo un error. Por favor, intenta de nuevo o contáctanos por WhatsApp.';
            } finally {
                // Rehabilitar botón
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                
                // Ocultar mensaje después de 5 segundos
                setTimeout(() => {
                    formMessage.style.display = 'none';
                }, 5000);
            }
        });
    }
    
    // ============================================
    // HEADER SCROLL EFFECT
    // ============================================
    const header = document.querySelector('.header');
    let lastScroll = 0;
    
    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;
        
        if (currentScroll > 100) {
            header.style.boxShadow = '0 2px 20px rgba(0,0,0,0.15)';
        } else {
            header.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
        }
        
        lastScroll = currentScroll;
    });
    
    // ============================================
    // ANIMACIONES AL HACER SCROLL
    // ============================================
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observar elementos para animación
    const animatedElements = document.querySelectorAll('.nivel-card, .service-card, .gallery-item, .mv-card');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
    
    console.log('✅ Página lista y funcionando');
    console.log('📱 Navegación SPA activada');
    console.log('🎠 Carrusel de imágenes funcionando');
    console.log('🖼️ Lightbox configurado');
    console.log('📝 Formulario con Google Sheets listo');
});
