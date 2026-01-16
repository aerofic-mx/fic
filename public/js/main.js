document.addEventListener("DOMContentLoaded", function() {
    // CONFIGURACIÓN DE CALENDARIOS
    const datePickers = document.querySelectorAll(".datepicker");

    if (datePickers.length > 0) {
        // 1. Calculamos la fecha de mañana para el inicio general (Vuelo de Ida)
        const manana = new Date();
        manana.setDate(manana.getDate() + 1);

        const config = { 
            minDate: manana, 
            locale: "es", 
            dateFormat: "Y-m-d", 
            disableMobile: "true" 
        };

        const salida = document.getElementById("fecha_salida");
        const regreso = document.getElementById("fecha_regreso");

        // Variable para guardar la instancia del calendario de regreso
        let fpRegreso = null;

        if (salida) {
            const fpSalida = flatpickr(salida, {
                ...config,
                onChange: (selectedDates, dateStr) => { 
                    if (fpRegreso && selectedDates.length > 0) {
                        // Tomamos la fecha seleccionada en la IDA
                        const fechaIda = selectedDates[0];
                        
                        // Creamos una nueva fecha basada en la IDA y le sumamos 1 día
                        const fechaMinimaRegreso = new Date(fechaIda);
                        fechaMinimaRegreso.setDate(fechaMinimaRegreso.getDate() + 1);

                        // Establecemos esa nueva fecha como el mínimo para el regreso
                        fpRegreso.set('minDate', fechaMinimaRegreso);
                        
                        // Opcional: Si el usuario ya había seleccionado una fecha de regreso 
                        // y ahora es inválida (menor a la nueva mínima), podrías limpiarla:
                        // fpRegreso.clear(); 
                    }
                }
            });

            if (regreso) {
                fpRegreso = flatpickr(regreso, config);
            }
        }
    }

    // LÓGICA DE UI GLOBAL (POPOVERS)
    window.closeAllPopovers = function() {
        document.querySelectorAll('.popover-panel').forEach(el => el.style.display = 'none');
    };

    document.querySelectorAll('.popover-trigger').forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const targetId = this.dataset.targetPopover;
            const targetPopover = document.getElementById(targetId);
            const isVisible = targetPopover.style.display === 'block';
            closeAllPopovers();
            if (!isVisible) {
                targetPopover.style.display = 'block';
                setTimeout(() => {
                    const rect = targetPopover.getBoundingClientRect();
                    const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
                    if (rect.bottom > viewportHeight) {
                        targetPopover.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
                    }
                }, 50);
            }
        });
    });

    document.addEventListener('click', () => closeAllPopovers());
    document.querySelectorAll('.popover-panel').forEach(panel => {
        panel.addEventListener('click', (e) => e.stopPropagation());
    });

    // BxUSCADOR DE AEROPUERTOS
    function updateAirportAvailability() {
        const origenEl = document.getElementById('origen_id');
        const destinoEl = document.getElementById('destino_id');
        if(!origenEl || !destinoEl) return; 

        const origenVal = origenEl.value;
        const destinoVal = destinoEl.value;

        const toggleDisabled = (listId, valueToDisable) => {
            const list = document.getElementById(listId);
            if (!list) return;
            const items = list.children;
            for (let i = 0; i < items.length; i++) {
                if (items[i].dataset.value === valueToDisable && valueToDisable !== "") {
                    items[i].classList.add('disabled');
                } else {
                    items[i].classList.remove('disabled');
                }
            }
        };
        toggleDisabled('destino-list', origenVal);
        toggleDisabled('origen-list', destinoVal);
    }

    document.querySelectorAll('.airport-list').forEach(list => {
        list.addEventListener('click', function(e) {
            e.stopPropagation(); 
            const item = e.target.closest('li');
            if (!item || item.classList.contains('disabled')) return;

            const value = item.dataset.value;
            const text = item.dataset.text;
            const popover = this.closest('.popover-panel');
            const triggerBtn = document.querySelector(`[data-target-popover="${popover.id}"]`);
            
            triggerBtn.querySelector('span').textContent = text;
            triggerBtn.querySelector('span').classList.remove('placeholder-text');
            triggerBtn.nextElementSibling.value = value;

            const searchInput = popover.querySelector('.airport-search-input');
            if (searchInput) {
                searchInput.value = '';
                const allItems = list.children;
                for (let i = 0; i < allItems.length; i++) allItems[i].style.display = "";
            }
            updateAirportAvailability();
            closeAllPopovers();
        });
    });

    document.querySelectorAll('.airport-search-input').forEach(input => {
        input.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const listId = this.dataset.listId;
            const list = document.getElementById(listId);
            const items = list.children;
            for (let i = 0; i < items.length; i++) {
                const item = items[i];
                const text = item.dataset.search || "";
                item.style.display = text.includes(filter) ? "" : "none";
            }
        });
    });

    // LÓGICA DE PASAJEROS
    const state = { adultos: 1, ninos: 0, bebes: 0 };

    window.updatePax = function(tipo, delta) {
        const warningMsg = document.getElementById('pax-warning-msg');
        if(warningMsg) warningMsg.style.display = 'none';

        let newValue = state[tipo] + delta;
        if (newValue < 0 || newValue > 9) return;
        if (tipo === 'adultos' && newValue < 1) { showWarning("Debe haber al menos un adulto."); return; }
        if (tipo === 'bebes' && delta > 0 && newValue > state.adultos) { showWarning("Un bebé por adulto máximo."); return; }
        if (tipo === 'adultos' && delta < 0 && state.bebes > newValue) { showWarning("Hay más bebés que adultos."); return; }

        state[tipo] = newValue;
        const viewEl = document.getElementById(`view_${tipo}`);
        const inputEl = document.getElementById(`input_${tipo}`);
        if(viewEl) viewEl.textContent = state[tipo];
        if(inputEl) inputEl.value = state[tipo];
        actualizarTextoResumen();
    };

    function showWarning(msg) {
        const div = document.getElementById('pax-warning-msg');
        if(div) { div.textContent = msg; div.style.display = 'block'; }
    }

    function actualizarTextoResumen() {
        const total = state.adultos + state.ninos + state.bebes;
        const inputTotal = document.getElementById('input_total_pasajeros');
        if(inputTotal) inputTotal.value = total;

        const claseEl = document.getElementById('input_clase');
        const btnText = document.getElementById('passenger-display-text');
        let clase = claseEl ? claseEl.value : 'Turista';
        
        let resumen = [];
        if (state.adultos > 0) resumen.push(`${state.adultos} Adt`);
        if (state.ninos > 0) resumen.push(`${state.ninos} Niñ`);
        if (state.bebes > 0) resumen.push(`${state.bebes} Beb`);
        
        let textoFinal = resumen.join(', ');
        if (textoFinal.length > 25) textoFinal = `${total} Pasajeros`;
        if(btnText) btnText.textContent = `${textoFinal}, ${clase}`;
    }

    // UTILS Y TABS
    window.seleccionarClase = function(el, val) {
        document.querySelectorAll('.class-option').forEach(e => e.classList.remove('active'));
        el.classList.add('active');
        const inputClase = document.getElementById('input_clase');
        if(inputClase) inputClase.value = val;
        actualizarTextoResumen();
    };
    
    const radioSencillo = document.getElementById('radioSencillo');
    const radioRedondo = document.getElementById('radioRedondo');
    const campoRegreso = document.getElementById('campo_fecha_regreso');
    const sep = document.getElementById('separador_fecha');
    const inputRegreso = document.getElementById('fecha_regreso');
    
    if(radioSencillo) {
        function toggleTrip() {
            if(radioSencillo.checked) {
                if(campoRegreso) campoRegreso.style.display = 'none';
                if(sep) sep.style.display = 'none';
                if(inputRegreso) { inputRegreso.value = ''; inputRegreso.removeAttribute('required'); }
            } else {
                if(campoRegreso) campoRegreso.style.display = 'flex';
                if(sep) sep.style.display = 'block';
            }
        }
        radioSencillo.addEventListener('change', toggleTrip);
        radioRedondo.addEventListener('change', toggleTrip);
        toggleTrip();
    }
    
    const btnB = document.getElementById('btnMostrarBuscar');
    const btnG = document.getElementById('btnMostrarGestionar');
    if(btnB && btnG){
        btnB.addEventListener('click', ()=>{
            document.getElementById('seccionBuscar').style.display='block';
            document.getElementById('seccionGestionar').style.display='none';
            btnB.classList.add('active'); btnG.classList.remove('active');
        });
        btnG.addEventListener('click', ()=>{
            document.getElementById('seccionBuscar').style.display='none';
            document.getElementById('seccionGestionar').style.display='block';
            btnG.classList.add('active'); btnB.classList.remove('active');
        });
    }

    // MENÚ MÓVIL (RESPONSIVE)
    const mobileBtn = document.getElementById('mobile-btn');
    const navMenu = document.getElementById('nav-menu');
    const body = document.body;

    if (mobileBtn && navMenu) {
        mobileBtn.addEventListener('click', (e) => {
            e.stopPropagation(); 
            navMenu.classList.toggle('active');
            body.classList.toggle('menu-open'); 
            const icon = mobileBtn.querySelector('i');
            if (navMenu.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-xmark');
            } else {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        });

        document.addEventListener('click', (e) => {
            if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && e.target !== mobileBtn) {
                navMenu.classList.remove('active');
                body.classList.remove('menu-open');
                const icon = mobileBtn.querySelector('i');
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        });
    }

    // 7. MAPA DE ASIENTOS
    
    // LÓGICA DE SELECCIÓN DE TARIFAS (reserva.php)
    const bookingConfig = document.getElementById('booking-config');
    
    if (bookingConfig) {
        const pax = parseInt(bookingConfig.dataset.pax);
        // data-base  IDA + VUELTA
        const precioBase = parseFloat(bookingConfig.dataset.base);
        // data-tua IDA + VUELTA
        const tuaUnitario = parseFloat(bookingConfig.dataset.tua);

        const btnTarifas = document.querySelectorAll('.btn-select-fare');

        btnTarifas.forEach(btn => {
            btn.addEventListener('click', function() {
                const type = this.dataset.type;
                const upgradePrice = parseFloat(this.dataset.price);
                const name = this.dataset.name;

                document.querySelectorAll('.fare-card').forEach(c => c.classList.remove('selected'));
                document.getElementById('card-' + type).classList.add('selected');

                // Cálculo completo: (BaseCombinada + Upgrade + TUA) * Pasajeros
                const costoUnitario = precioBase + upgradePrice + tuaUnitario;
                const costoTotal = costoUnitario * pax;

                const displayFareName = document.getElementById('display-fare-name');
                const displayUpgrade = document.getElementById('display-upgrade');
                const displayTotal = document.getElementById('display-total-final');

                if (displayFareName) displayFareName.textContent = name;
                if (displayUpgrade) displayUpgrade.textContent = 'Extra: $' + upgradePrice;
                if (displayTotal) displayTotal.textContent = '$' + costoTotal.toLocaleString('es-MX') + ' MXN';

                document.getElementById('input_tarifa_tipo').value = type;
                document.getElementById('input_precio_final').value = costoTotal;

                const bar = document.getElementById('selection-summary-bar');
                if (bar) bar.classList.add('active');
            });
        });
    }

    // LÓGICA DE SELECCIÓN DE ASIENTOS (pasajeros.php)
    const seatConfig = document.getElementById('seat-config');
    
    if (seatConfig) {
        let activePaxId = seatConfig.dataset.firstPax; 

        document.querySelectorAll('.pax-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // IMPORTANTE: Si el click fue en un input (escribiendo nombre), no cambiamos el foco
                if (e.target.tagName === 'INPUT') return;

                document.querySelectorAll('.pax-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                activePaxId = this.dataset.id;
            });
        });

        document.querySelectorAll('.seat').forEach(seat => {
            seat.addEventListener('click', function() {
                if (this.classList.contains('occupied')) return;

                const seatNum = this.dataset.seat;
                const inputHidden = document.getElementById('input_' + activePaxId);
                const cardDisplay = document.querySelector(`#card_${activePaxId} .pax-seat-display`);
                
                // Toggle asiento propio (deseleccionar)
                if (this.classList.contains('selected') && inputHidden.value === seatNum) {
                    this.classList.remove('selected');
                    inputHidden.value = '';
                    cardDisplay.textContent = 'Sin asignar';
                    cardDisplay.classList.remove('active-seat-text'); // Clase opcional para estilo
                    return;
                }

                // Robar asiento de otro (si ya estaba seleccionado por otro pax)
                document.querySelectorAll('.pax-card').forEach(card => {
                    const otherInput = document.getElementById('input_' + card.dataset.id);
                    if (otherInput.value === seatNum) {
                        otherInput.value = '';
                        card.querySelector('.pax-seat-display').textContent = 'Sin asignar';
                    }
                });

                // Limpiar mi asiento previo (si yo ya tenía uno)
                const myPrevSeat = inputHidden.value;
                if (myPrevSeat) {
                    const prevSeatEl = document.querySelector(`.seat[data-seat="${myPrevSeat}"]`);
                    if (prevSeatEl) prevSeatEl.classList.remove('selected');
                }

                // Limpiar visualmente mapa para asegurar consistencia
                document.querySelectorAll('.seat.selected').forEach(s => {
                    if (s.dataset.seat === seatNum) s.classList.remove('selected');
                });

                // Asignar nuevo asiento
                this.classList.add('selected');
                inputHidden.value = seatNum;
                cardDisplay.textContent = seatNum;

                // Auto-Avance: Buscar siguiente pasajero sin asiento
                selectNextPassenger();
            });
        });

        function selectNextPassenger() {
            const allPax = document.querySelectorAll('.pax-card');
            for (let card of allPax) {
                const input = document.getElementById('input_' + card.dataset.id);
                if (input.value === '') {
                    // Simular clic seguro
                    card.classList.add('active');
                    // Desactivar hermanos
                    allPax.forEach(c => { if(c !== card) c.classList.remove('active'); });
                    activePaxId = card.dataset.id;
                    break;
                }
            }
        }
    }

    //LÓGICA DE PAGO (PAYPAL + BACKEND)
    const paypalContainer = document.getElementById('paypal-button-container');
    const paymentData = document.getElementById('payment-data');

    if (paypalContainer && paymentData && typeof paypal !== 'undefined') {
        
        const precioTotal = paymentData.dataset.total;
        const numeroVuelo = paymentData.dataset.flight;

        paypal.Buttons({
            style: {
                layout: 'vertical',
                color:  'gold',
                shape:  'rect',
                label:  'pay',
                height: 45
            },
            
            // 1. Crear Orden en PayPal
            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        description: `Vuelo AeroFic ${numeroVuelo}`,
                        amount: {
                            value: precioTotal
                        }
                    }]
                });
            },
            
            // 2. Cuando el usuario paga exitosamente en la ventana de PayPal
            onApprove: function(data, actions) {
                return actions.order.capture().then(function(details) {
                    
                    // AQUÍ CONECTAMOS CON LA BASE DE DATOS
                    // No redirigimos todavía. Primero enviamos los datos a procesar_compra.php
                    fetch('procesar_compra.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            paypalOrderID: data.orderID,
                            payerName: details.payer.name.given_name
                        })
                    })
                    .then(response => response.json())
                    .then(dataDB => {
                        if (dataDB.success) {
                            // ÉXITO REAL:
                            // CAMBIO AQUÍ: Agregamos "&code=" + dataDB.codigoReserva a la URL
                            window.location.href = "confirmacion.php?status=success&order=" + data.orderID + "&code=" + dataDB.codigoReserva;
                        } else {
                            console.error("Error DB:", dataDB.message);
                            alert('Tu pago fue procesado pero hubo un error guardando la reserva. Contacta soporte. Ref: ' + data.orderID);
                        }
                    })
                    .catch(error => {
                        console.error('Error Fetch:', error);
                        alert('Error de conexión al procesar la reserva.');
                    });
                });
            },
            
            // 3. Manejo de errores de PayPal
            onError: function (err) {
                console.error('Error en PayPal:', err);
                alert('Hubo un error iniciando el pago con PayPal.');
            }
        }).render('#paypal-button-container');
    }

    // VALIDACIÓN OBLIGATORIA DE ASIENTOS (NUEVO)
    const formAsientos = document.getElementById('form-asientos');
    
    if (formAsientos) {
        formAsientos.addEventListener('submit', function(e) {
            let hayErrores = false;
            let primerErrorNombre = "";

            // Buscamos todas las tarjetas de pasajeros
            const tarjetas = document.querySelectorAll('.pax-card');

            tarjetas.forEach(card => {
                const id = card.dataset.id;
                const inputAsiento = document.getElementById('input_' + id);
                
                // Limpiar errores previos
                card.style.border = ""; 
                
                // Validar si el input hidden está vacío
                if (!inputAsiento || inputAsiento.value.trim() === "") {
                    hayErrores = true;
                    
                    // Resaltar tarjeta en rojo
                    card.style.border = "2px solid #ef4444";
                    card.style.backgroundColor = "#fef2f2";
                    
                    // Obtener nombre para el mensaje (si ya fue escrito)
                    if (!primerErrorNombre) {
                        //Buscamos el input de nombre (pasajeros.php) o el label (cambiar_asientos.php)
                        const inputNombre = card.querySelector('input[name^="nombres"]');
                        const labelNombre = card.querySelector('.pax-label');
                        
                        if (inputNombre && inputNombre.value) {
                            primerErrorNombre = inputNombre.value;
                        } else if (labelNombre) {
                            primerErrorNombre = labelNombre.textContent.replace('Pasajero ' + id, '').trim() || 'Pasajero ' + id;
                        }
                    }
                }
            });

            if (hayErrores) {
                e.preventDefault(); // DETIENE EL ENVÍO
                
                // Mensaje de alerta
                const msg = primerErrorNombre
                    ? `Por favor selecciona un asiento para: ${primerErrorNombre} y los demás pasajeros.`
                    : "Por favor selecciona asientos para todos los pasajeros antes de continuar.";
                
                alert(msg);
                
                // Scroll hacia arriba para que vea el error
                document.querySelector('.seat-selection-layout').scrollIntoView({ behavior: 'smooth' });
            }
        });
    }

    const ticketPage = document.getElementById('ticket-page-container');
    if (ticketPage) {
        setTimeout(() => {
            window.print();
        }, 1000);
    }

    /* MODAL PERSONALIZADO (Check-in Cancelar)*/

// Abrir Modal
window.abrirModalCancelacion = function() {
    const modal = document.getElementById('modal-cancelar');
    if (modal) {
        modal.style.display = 'flex';
        // Pequeño retardo para animación CSS (bounce-in)
        setTimeout(() => {
            const card = modal.querySelector('.modal-card');
            if (card) card.classList.add('active');
        }, 10);
    }
};

// Cerrar Modal
window.cerrarModalCancelacion = function() {
    const modal = document.getElementById('modal-cancelar');
    if (modal) {
        modal.style.display = 'none';
    }
};

// Confirmar y Enviar Formulario
window.confirmarCancelacion = function() {
    const form = document.getElementById('form-cancelar');
    if (form) {
        // Feedback visual en el botón (loading)
        const btnDanger = document.querySelector('.btn-modal.danger');
        if(btnDanger) {
            const originalText = btnDanger.innerHTML;
            btnDanger.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Procesando...';
            btnDanger.disabled = true;
        }
        form.submit();
    }
};

// Cerrar al hacer clic fuera del modal (Overlay)
window.addEventListener('click', function(event) {
    const modal = document.getElementById('modal-cancelar');
    if (modal && event.target === modal) {
        modal.style.display = "none";
    }
});

/* MODAL DE CONFIRMACIÓN (Check-in Success) */

// Abrir Modal Confirmar
window.abrirModalConfirmacion = function() {
    const modal = document.getElementById('modal-confirmar');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => {
            const card = modal.querySelector('.modal-card');
            if (card) card.classList.add('active');
        }, 10);
    }
};

// Cerrar Modal Confirmar
window.cerrarModalConfirmacion = function() {
    const modal = document.getElementById('modal-confirmar');
    if (modal) {
        modal.style.display = 'none';
    }
};

// Enviar Confirmación
window.enviarConfirmacion = function() {
    const form = document.getElementById('form-checkin');
    if (form) {
        const btnPrimary = document.querySelector('#modal-confirmar .btn-modal.primary');
        if(btnPrimary) {
            btnPrimary.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generando...';
            btnPrimary.disabled = true;
        }
        form.submit();
    }
};

// Cerrar al hacer clic fuera (Overlay) - Actualizado para ambos modales
window.addEventListener('click', function(event) {
    const modalCancel = document.getElementById('modal-cancelar');
    const modalConfirm = document.getElementById('modal-confirmar');
    
    if (modalCancel && event.target === modalCancel) {
        modalCancel.style.display = "none";
    }
    if (modalConfirm && event.target === modalConfirm) {
        modalConfirm.style.display = "none";
    }
});

}); // Fin del DOMContentLoaded