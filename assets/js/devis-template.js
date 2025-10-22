document.addEventListener('DOMContentLoaded', function () {
    // --- Récupération des données passées par WordPress ---
    const subTotal = parseFloat(devisData.subTotal);
    const tvaRate = parseFloat(devisData.tvaRate);
    const currencySymbol = devisData.currencySymbol;

    // --- Références aux éléments du DOM ---
    const ipCheckboxes = document.querySelectorAll('input[name="ip_option"]');

    function formatCurrency(value) {
        // Formate le nombre en 2 décimales, avec un point comme séparateur décimal et un espace comme séparateur de milliers
        return value.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$& ').replace('.', ',');
    }

    function recalculateTotals() {
        let ipModifier = 0;
        let ipText = 'Licence Standard (incluse)';
        const selectedIpCheckbox = document.querySelector('input[name="ip_option"]:checked');

        if (selectedIpCheckbox) {
            ipModifier = parseFloat(selectedIpCheckbox.dataset.modifier);
            ipText = selectedIpCheckbox.parentElement.querySelector('strong').textContent;
        }

        // 1. Calculer tous les montants
        const ipCost = subTotal * ipModifier;
        const totalHT = subTotal + ipCost;
        const tvaAmount = totalHT * tvaRate;
        const totalTTC = totalHT + tvaAmount;
        console.log(tvaRate);
        // 2. Mettre à jour le <tfoot> de la table principale
        const ipCostRow = document.getElementById('ip-cost-row');
        if (ipCost > 0) {
            ipCostRow.style.display = 'table-row';
            document.getElementById('ip-text-display').textContent = ipText;
            document.getElementById('ip-cost-display').textContent = formatCurrency(ipCost);
        } else {
            ipCostRow.style.display = 'none';
        }

        document.getElementById('total-ht-display').textContent = formatCurrency(totalHT);
        document.getElementById('tva-amount-display').textContent = formatCurrency(tvaAmount);
        document.getElementById('total-ttc-display').textContent = formatCurrency(totalTTC);

        // 3. Mettre à jour le résumé financier dans l'aside
        document.getElementById('total-ttc-aside').textContent = formatCurrency(totalTTC);
        document.getElementById('payment-1').textContent = formatCurrency(totalTTC * 0.3);
        document.getElementById('payment-2').textContent = formatCurrency(totalTTC * 0.4);
        document.getElementById('payment-3').textContent = formatCurrency(totalTTC * 0.3);
    }

    // Assurer qu'un seul checkbox de PI peut être coché à la fois
    ipCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            if (this.checked) {
                ipCheckboxes.forEach(otherCheckbox => {
                    if (otherCheckbox !== this) {
                        otherCheckbox.checked = false;
                    }
                });
            }
            // S'il n'y a plus de case cochée, on force la "standard" à être cochée
            const anyChecked = Array.from(ipCheckboxes).some(cb => cb.checked);
            if (!anyChecked) {
                document.querySelector('input[name="ip_option"][value="standard"]').checked = true;
            }
            recalculateTotals();
        });
    });

    // Calcul initial au chargement
    recalculateTotals();
});

// --- GESTION DE L'ACCEPTATION DU DEVIS ---
const acceptForm = document.getElementById('accept-devis-form');
if (acceptForm) {
    acceptForm.addEventListener('submit', function (e) {
        e.preventDefault(); // On empêche la soumission classique du formulaire

        const submitButton = this.querySelector('button[type="submit"]');
        const feedbackDiv = document.getElementById('accept-feedback');
        submitButton.disabled = true;
        feedbackDiv.textContent = 'Envoi en cours...';
        feedbackDiv.style.color = 'var(--muted)';

        // On récupère les choix du client

        const maintenanceRadio = document.querySelector('input[name="maintenance_option"]:checked');
        const selectedMaintenance = maintenanceRadio ? maintenanceRadio.value : 'none'; // Prend 'none' si rien n'est coché

        const ipCheckbox = document.querySelector('input[name="ip_option"]:checked');
        const selectedIp = ipCheckbox ? ipCheckbox.value : 'standard'; // Prend 'standard' si rien n'est coché



        // On crée un objet FormData avec les données du formulaire
        const formData = new FormData(this);
        // On ajoute les options choisies
        formData.append('selected_maintenance', selectedMaintenance);
        formData.append('selected_ip', selectedIp);
        formData.append('action', 'accept_devis'); // Action pour l'API Ajax de WordPress

        // Envoi des données à l'API via Ajax
        fetch(devisData.ajaxUrl, {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    feedbackDiv.textContent = result.data.message;
                    feedbackDiv.style.color = 'var(--success)';
                    // On cache le formulaire et les boutons principaux
                    document.querySelector('.actions').style.display = 'none';
                    acceptForm.style.display = 'none';
                } else {
                    feedbackDiv.textContent = 'Erreur : ' + result.data.message;
                    feedbackDiv.style.color = 'var(--danger)';
                    submitButton.disabled = false;
                }
            })
            .catch(error => {
                feedbackDiv.textContent = 'Une erreur réseau est survenue. Veuillez réessayer.';
                feedbackDiv.style.color = 'var(--danger)';
                submitButton.disabled = false;
            });
    });

   }