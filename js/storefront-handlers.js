document.addEventListener('DOMContentLoaded', () => {
    // ensure cart-toast exists
    let cartToast = document.getElementById('cart-toast');
    if (!cartToast) {
        cartToast = document.createElement('div');
        cartToast.id = 'cart-toast';
        cartToast.className = 'cart-toast hidden';
        document.body.appendChild(cartToast);
    }

    function showToast(message) {
        cartToast.textContent = message;
        cartToast.classList.add('show');
        setTimeout(() => cartToast.classList.remove('show'), 2200);
    }

    let cartCountBadge = document.querySelector('.cart-count-badge');
    function setCartBadge(count) {
        if (count <= 0) {
            if (cartCountBadge) { cartCountBadge.remove(); cartCountBadge = null; }
            return;
        }
        if (cartCountBadge) { cartCountBadge.textContent = count; return; }
        const cartLink = document.querySelector('.cart-link');
        if (!cartLink) return;
        cartCountBadge = document.createElement('span');
        cartCountBadge.className = 'cart-count-badge';
        cartCountBadge.textContent = count;
        cartLink.appendChild(cartCountBadge);
    }

    async function addToCart(productId, fallbackName) {
        if (!productId) return;
        try {
            const response = await fetch('add_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: Number(productId) })
            });
            const data = await response.json();
            if (response.ok && data.success) {
                showToast(data.message || (fallbackName + ' added to cart'));
                setCartBadge(Number(data.cart_count || 0));
            } else {
                showToast(data.message || 'Failed to add item to cart');
            }
        } catch (err) {
            showToast('Unable to add item to cart right now');
        }
    }

    // Expose a safe global helper for pages (product.php) to call centralized addToCart
    window.storefrontAddToCart = async function(productId, fallbackName) {
        return await addToCart(productId, fallbackName);
    };

    // Quick-view popup handling (if page provides popup markup)
    const productPopup = document.getElementById('product-popup-overlay');
    if (productPopup) {
        const popupImage = document.getElementById('popup-image');
        const popupName = document.getElementById('popup-name');
        const popupPrice = document.getElementById('popup-price');
        const popupDescription = document.getElementById('popup-description');
        const popupSpecs = document.getElementById('popup-specs');

        function populatePopupFromCard(card) {
            const specs = JSON.parse(card.dataset.specs || '[]');
            if (popupImage) popupImage.src = card.dataset.image || 'https://via.placeholder.com/600x420?text=No+Image';
            if (popupName) popupName.textContent = card.dataset.name || '';
            if (popupPrice) popupPrice.textContent = card.dataset.price ? ('$' + card.dataset.price) : '';
            if (popupDescription) popupDescription.textContent = card.dataset.description || '';
            if (popupSpecs) {
                popupSpecs.innerHTML = '';
                if (Array.isArray(specs) && specs.length > 0) {
                    specs.slice(0, 2).forEach((spec) => {
                        const specItem = document.createElement('span');
                        specItem.textContent = spec.title + ': ' + spec.value;
                        popupSpecs.appendChild(specItem);
                    });
                    if (specs.length > 2) {
                        const moreSpecs = document.createElement('span');
                        moreSpecs.textContent = '+' + (specs.length - 2) + ' more specs';
                        popupSpecs.appendChild(moreSpecs);
                    }
                } else {
                    const noSpec = document.createElement('span');
                    noSpec.textContent = 'No specifications added.';
                    popupSpecs.appendChild(noSpec);
                }
            }
        }

        function openPopup(card) {
            populatePopupFromCard(card);
            productPopup.dataset.productId = card.dataset.productId || '';
            productPopup.classList.remove('hidden');
        }

        function closePopup() {
            productPopup.classList.add('hidden');
            delete productPopup.dataset.productId;
        }

        document.querySelectorAll('.btn-quick-view').forEach((button) => {
            button.addEventListener('click', (ev) => {
                const card = button.closest('.product-card');
                if (card) openPopup(card);
            });
        });

        document.querySelector('.popup-close')?.addEventListener('click', closePopup);
        productPopup.addEventListener('click', (event) => {
            if (event.target === productPopup) closePopup();
        });

        document.querySelector('.add-cart-popup')?.addEventListener('click', async () => {
            const name = (popupName && popupName.textContent) ? popupName.textContent : 'Item';
            const pid = productPopup.dataset.productId || null;
            await addToCart(pid, name);
            closePopup();
        });

        // Expose a helper to populate & open the popup from other pages (product.php)
        window.storefrontOpenPopup = function(data) {
            try {
                if (!data) return;
                if (popupImage && data.image) popupImage.src = data.image;
                if (popupName && data.name) popupName.textContent = data.name;
                if (popupPrice && typeof data.price !== 'undefined') popupPrice.textContent = '$' + data.price;
                if (popupDescription && data.description) popupDescription.textContent = data.description;
                if (popupSpecs) {
                    popupSpecs.innerHTML = '';
                    if (Array.isArray(data.specs) && data.specs.length > 0) {
                        data.specs.slice(0, 2).forEach((spec) => {
                            const specItem = document.createElement('span');
                            specItem.textContent = spec.title + ': ' + spec.value;
                            popupSpecs.appendChild(specItem);
                        });
                        if (data.specs.length > 2) {
                            const moreSpecs = document.createElement('span');
                            moreSpecs.textContent = '+' + (data.specs.length - 2) + ' more specs';
                            popupSpecs.appendChild(moreSpecs);
                        }
                    } else {
                        const noSpec = document.createElement('span');
                        noSpec.textContent = 'No specifications added.';
                        popupSpecs.appendChild(noSpec);
                    }
                }
                productPopup.dataset.productId = data.productId || '';
                productPopup.classList.remove('hidden');
            } catch (e) {
                // ignore
            }
        };
    } else {
        // If no popup present, preserve navigation behavior for quick-view buttons
        document.querySelectorAll('.btn-quick-view').forEach((button) => {
            button.addEventListener('click', () => {
                const card = button.closest('.product-card');
                if (card) {
                    const id = card.dataset.productId;
                    if (id) window.location.href = 'product.php?id=' + encodeURIComponent(id);
                }
            });
        });
    }

    document.querySelectorAll('.btn-add-cart').forEach((button) => {
        button.addEventListener('click', async (event) => {
            // guard against duplicate handling (double-clicks or multiple bindings)
            if (button.dataset.processing === '1') {
                return;
            }
            button.dataset.processing = '1';
            try {
                const card = button.closest('.product-card');
                if (!card) return;
                await addToCart(card.dataset.productId, card.dataset.name || 'Item');
            } finally {
                // short delay to avoid immediate re-triggers
                setTimeout(() => { delete button.dataset.processing; }, 300);
            }
        });
    });
});
