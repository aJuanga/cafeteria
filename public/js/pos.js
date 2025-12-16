// POS Logic
let currentCart = [];
let currentTotal = 0;

function addToCart(product) {
    const existingItem = currentCart.find(item => item.id === product.id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        currentCart.push({ ...product, quantity: 1 });
    }
    updateCartUI();
}

function updateCartUI() {
    const cartContainer = document.getElementById('cartItems');
    cartContainer.innerHTML = '';
    currentTotal = 0;

    if (currentCart.length === 0) {
        cartContainer.innerHTML = `
            <div class="text-center mt-5" style="color: #6c757d;">
                <i class="bi bi-cart-x" style="font-size: 3rem; opacity: 0.5;"></i>
                <p class="fw-bold">Carrito vacío</p>
                <p class="small">Selecciona productos para comenzar</p>
            </div>
        `;
    } else {
        currentCart.forEach((item, index) => {
            const itemTotal = item.price * item.quantity;
            currentTotal += itemTotal;

            const el = document.createElement('div');
            el.className = 'cart-item mb-3 p-3 border rounded';
            el.innerHTML = `
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1">
                        <div class="fw-bold text-dark">${item.name}</div>
                        <small class="text-muted">Bs. ${item.price.toFixed(2)} c/u</small>
                    </div>
                    <button class="btn btn-sm btn-danger" onclick="removeFromCart(${index})" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <div class="btn-group" role="group">
                        <button class="btn btn-outline-secondary btn-sm" onclick="decreaseQuantity(${index})">
                            <i class="bi bi-dash"></i>
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" disabled style="min-width: 50px;">
                            ${item.quantity}
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="increaseQuantity(${index})">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                    <span class="fw-bold text-success fs-5">Bs. ${itemTotal.toFixed(2)}</span>
                </div>
            `;
            cartContainer.appendChild(el);
        });
    }

    document.getElementById('totalAmount').innerText = currentTotal.toFixed(2);
}

function removeFromCart(index) {
    currentCart.splice(index, 1);
    updateCartUI();
}

function increaseQuantity(index) {
    currentCart[index].quantity++;
    updateCartUI();
}

function decreaseQuantity(index) {
    if (currentCart[index].quantity > 1) {
        currentCart[index].quantity--;
        updateCartUI();
    } else {
        removeFromCart(index);
    }
}

function openPaymentModal() {
    if (currentCart.length === 0) {
        const emptyCartModal = new bootstrap.Modal(document.getElementById('emptyCartModal'));
        emptyCartModal.show();
    } else {
        const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
        paymentModal.show();
    }
}

function filterCategory(categoryId) {
    const products = document.querySelectorAll('.product-card');
    products.forEach(p => {
        if (categoryId === 'all' || p.dataset.category === categoryId) {
            p.style.display = 'flex';
        } else {
            p.style.display = 'none';
        }
    });

    // Update active tab
    document.querySelectorAll('.btn-category').forEach(btn => btn.classList.remove('btn-primary', 'text-white'));
    document.querySelectorAll('.btn-category').forEach(btn => btn.classList.add('btn-outline-secondary'));

    const activeBtn = document.querySelector(`button[onclick="filterCategory('${categoryId}')"]`);
    if (activeBtn) {
        activeBtn.classList.remove('btn-outline-secondary');
        activeBtn.classList.add('btn-primary', 'text-white');
    }
}

// Calculator logic for payment modal
let inputPayment = '';
function appendCalc(num) {
    inputPayment += num;
    updateCalcDisplay();
}

function clearCalc() {
    inputPayment = '';
    updateCalcDisplay();
}

function updateCalcDisplay() {
    const display = document.getElementById('paymentInput');
    if (display) display.value = inputPayment;

    const changeDisplay = document.getElementById('changeDisplay');
    if (changeDisplay && inputPayment) {
        const paid = parseFloat(inputPayment);
        const change = paid - currentTotal;
        changeDisplay.innerText = change >= 0 ? change.toFixed(2) : '0.00';
        changeDisplay.className = change >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
    }
}

// Mostrar total en el modal cuando se abre
document.addEventListener('DOMContentLoaded', function() {
    const paymentModal = document.getElementById('paymentModal');
    if (paymentModal) {
        paymentModal.addEventListener('show.bs.modal', function() {
            document.getElementById('modalTotal').innerText = currentTotal.toFixed(2);
            inputPayment = '';
            updateCalcDisplay();
        });
    }

    // Sincronizar cuando el usuario escribe directamente
    const paymentInput = document.getElementById('paymentInput');
    if (paymentInput) {
        paymentInput.addEventListener('input', function() {
            inputPayment = this.value;
            // Actualizar el cambio
            const changeDisplay = document.getElementById('changeDisplay');
            if (changeDisplay && inputPayment) {
                const paid = parseFloat(inputPayment);
                const change = paid - currentTotal;
                changeDisplay.innerText = change >= 0 ? change.toFixed(2) : '0.00';
                changeDisplay.className = change >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
            }
        });
    }
});

// Función para mostrar errores en modal
function showError(message) {
    document.getElementById('errorMessage').innerText = message;
    const errorModal = new bootstrap.Modal(document.getElementById('errorModal'));
    errorModal.show();
}

// Procesar el pago
function processPayment() {
    const montoRecibido = parseFloat(inputPayment) || 0;

    if (montoRecibido < currentTotal) {
        showError('El monto recibido es insuficiente');
        return;
    }

    // Enviar datos al servidor
    const formData = new FormData();
    formData.append('accion', 'procesar_venta');
    formData.append('carrito', JSON.stringify(currentCart));
    formData.append('total', currentTotal.toFixed(2));
    formData.append('monto_recibido', montoRecibido.toFixed(2));

    fetch('app/controllers/processors/procesar_venta.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        // Intentar parsear como JSON
        try {
            return JSON.parse(text);
        } catch (e) {
            showError('Error: El servidor devolvió una respuesta inválida.');
            throw new Error('Respuesta inválida del servidor');
        }
    })
    .then(data => {
        if (data.success) {
            const cambio = data.data.cambio;

            // Mostrar datos en el modal de éxito
            document.getElementById('successTotal').innerText = currentTotal.toFixed(2);
            document.getElementById('successRecibido').innerText = montoRecibido.toFixed(2);
            document.getElementById('successCambio').innerText = cambio.toFixed(2);

            // Cerrar modal de pago
            const paymentModal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));
            if (paymentModal) {
                paymentModal.hide();
            }

            // Limpiar input
            inputPayment = '';
            updateCalcDisplay();

            // Esperar a que el modal de pago se cierre antes de mostrar el de éxito
            setTimeout(() => {
                // Mostrar modal de éxito
                const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                successModal.show();

                // Limpiar carrito cuando se cierre el modal de éxito
                document.getElementById('successModal').addEventListener('hidden.bs.modal', function() {
                    currentCart = [];
                    currentTotal = 0;
                    updateCartUI();
                }, { once: true });
            }, 300);
        } else {
            showError('Error al procesar la venta: ' + data.message);
        }
    })
    .catch(error => {
        showError('Error de conexión al procesar la venta');
    });
}
