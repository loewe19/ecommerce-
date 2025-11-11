// =============================================
// CHATBOT CORRIGÉ AVEC FALLBACK GARANTI
// =============================================

class RobustChatbot {
    constructor() {
        this.isOnline = false;
        this.initializeChatbot();
    }

    async initializeChatbot() {
        // Test de la connexion API au démarrage
        this.isOnline = await this.testConnection();
        console.log('Chatbot status:', this.isOnline ? 'En ligne' : 'Mode local');
    }

    async testConnection() {
        try {
            const testResponse = await fetch('api-chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    messages: [{ role: 'user', content: 'test' }],
                    max_tokens: 10
                })
            });
            return testResponse.ok;
        } catch (error) {
            console.warn('API non disponible, mode local activé');
            return false;
        }
    }

    async processInput(userInput) {
        const cleanInput = userInput.trim().toLowerCase();
        
        // D'abord essayer l'API si disponible
        if (this.isOnline) {
            try {
                const apiResponse = await this.callAPI(userInput);
                if (apiResponse && apiResponse.response) {
                    return apiResponse;
                }
            } catch (error) {
                console.warn('Échec API, basculement vers mode local');
                this.isOnline = false;
            }
        }
        
        // Fallback vers le mode local
        return this.getLocalResponse(cleanInput);
    }

    async callAPI(userInput) {
        const response = await fetch('api-chatbot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                messages: [
                    {
                        role: 'system',
                        content: 'Tu es Élise, conseillère en décoration pour Maison Harmonie. Réponds brièvement et utilement.'
                    },
                    {
                        role: 'user', 
                        content: userInput
                    }
                ],
                max_tokens: 300,
                temperature: 0.7
            })
        });

        if (!response.ok) {
            throw new Error('API error: ' + response.status);
        }

        const data = await response.json();
        
        if (data.error) {
            throw new Error(data.error);
        }

        return {
            response: data.choices[0].message.content,
            suggestions: this.generateSuggestions(userInput),
            type: 'api'
        };
    }

    getLocalResponse(userInput) {
        // Base de connaissances étendue en mode local
        const responses = {
            // Salutations
            'bonjour': `Bonjour ! 👋 Je suis Élise, votre conseillère déco chez Maison Harmonie. Comment puis-vous aider votre intérieur aujourd'hui ?`,
            'bonsoir': `Bonsoir ! 🌙 Je suis Élise de Maison Harmonie. Un projet déco pour ce soir ?`,
            'salut': `Salut ! 😊 Élise à votre service. Parlez-moi de votre projet déco !`,
            
            // Horaires
            'horaire': `🕒 **Nos horaires :**
• **Lun-Ven :** 9h30-19h00
• **Samedi :** 9h00-18h00  
• **Dimanche :** 10h00-17h00
📞 Service client : 7j/7 de 8h à 20h`,

            'ouvert': `🏪 **Nous sommes ouverts :**
Lundi au vendredi : 9h30-19h00
Week-end : Samedi 9h-18h / Dimanche 10h-17h
Venez nous voir ! ✨`,

            // Livraison
            'livraison': `🚚 **Livraison OFFERTE** dès 79€ !
• Délai : 3-5 jours ouvrés
• France entière + Corse
• Installation possible
• Suivi en temps réel`,

            'livrer': `📦 **Service de livraison :**
✓ Offerte dès 79€ d'achat
✓ 3-5 jours ouvrés
✓ Options installation disponibles
✓ Suivi SMS/email`,

            // Produits
            'canapé': `🛋️ **Nos canapés :**
• **2 places :** 140-160cm
• **3 places :** 180-220cm  
• **Matériaux :** Velours, Cuir, Tissu
• **Garantie :** 10 ans structure`,

            'canape': `🛋️ **Guide canapé :**
• Mesures standard disponibles
• Essais en magasin
• Livraison et installation
• Retour sous 30 jours`,

            'table': `🍽️ **Nos tables :**
• **Bois massif :** Chêne, Noyer, Hêtre
• **Tailles :** 4 à 8 personnes
• **Extensibles :** Oui, sur certains modèles
• **Style :** Moderne, Rustique, Scandinave`,

            // Prix et budget
            'prix': `💰 **Nos gammes :**
• **Entrée de gamme :** À partir de 199€
• **Gamme moyenne :** 400-900€
• **Premium :** 1000-2500€
💳 **3x sans frais** disponible !`,

            'budget': `🎯 **Conseil budget :**
• Canapé : 400-1200€
• Table : 300-900€
• Chaise : 100-300€
• Meuble TV : 200-600€
💎 **Rapport qualité-prix exceptionnel**`,

            'cher': `💡 **Notre valeur :**
Nos prix reflètent la qualité des matériaux et le savoir-faire. Meubles durables avec garanties longues. Financement 3x sans frais disponible.`,

            // Services
            'retour': `🔄 **Retours GRATUITS :**
• 30 jours pour changer d'avis
• Produits non assemblés
• Emballage d'origine
• Remboursement sous 14 jours`,

            'garantie': `🛡️ **Garanties :**
• Structure : 10 ans
• Mécanismes : 5 ans  
• Tissus : 2 ans
• Assistance technique incluse`,

            // Contact
            'contact': `📞 **Nous contacter :**
• **Téléphone :** 01 23 45 67 89
• **Email :** contact@maisonharmonie.fr
• **Chat :** Ici même !
• **Magasin :** 123 Avenue de la Décoration, Paris`,

            'appeler': `📞 **Service client :** 01 23 45 67 89
Disponible du lundi au dimanche de 8h à 20h. Nos conseillers sont là pour vous !`,

            // Conseil déco
            'déco': `🎨 **Conseils déco :**
• Prenez les mesures de votre pièce
• Pensez à la circulation
• Harmonisez les couleurs
• Mélangez textures et matières
📐 **Service conseil gratuit en magasin !**`,

            'conseil': `💡 **Mes conseils Élise :**
1. Mesurez bien votre espace
2. Pensez à l'éclairage naturel
3. Créez des zones fonctionnelles
4. Ajoutez des plantes pour la vie
🎯 **Venez en magasin pour un conseil personnalisé !**`,

            // Promotions
            'promo': `🔥 **Promotions en cours :**
• -30% sur la collection été
• -25% sur les canapés velours
• Livraison OFFERTE toute l'année
• Financement 3x sans frais
💎 **Nouveautés chaque semaine !**`,

            'soldes': `🎁 **Soldes d'hiver :**
• Jusqu'à -50% sur une sélection
• Meubles de salon en promotion
• Décoration à prix réduits
⏰ **Offres limitées dans le temps !**`,

            // Default response
            'default': `Je suis Élise, votre experte déco chez Maison Harmonie ! 🏠

Je peux vous aider avec :
• 🛋️ **Choix de meubles** (canapés, tables, etc.)
• 🚚 **Livraison offerte** dès 79€
• 💰 **Promotions** et financement
• 📞 **Contact** et horaires
• 🎨 **Conseils déco** personnalisés

**Dites-moi ce qui vous intéresse !** 😊`
        };

        // Recherche de correspondance
        for (const [keyword, response] of Object.entries(responses)) {
            if (userInput.includes(keyword)) {
                return {
                    response: response,
                    suggestions: this.generateSuggestions(keyword),
                    type: 'local'
                };
            }
        }

        // Réponse par défaut
        return {
            response: responses.default,
            suggestions: ['🛋️ Canapés', '🚚 Livraison', '💰 Prix', '📞 Contact'],
            type: 'default'
        };
    }

    generateSuggestions(context) {
        const suggestionMap = {
            'bonjour': ['🛋️ Voir canapés', '🚚 Infos livraison', '💰 Budget', '🎨 Conseil déco'],
            'horaire': ['📅 Prendre RDV', '📞 Contact urgent', '🏠 Adresse magasin'],
            'livraison': ['📦 Suivi commande', '💶 Installation', '⏰ Délais'],
            'canapé': ['📏 Guide mesures', '🎨 Coloris', '💺 Essayer en magasin'],
            'table': ['🪑 Choisir chaises', '📐 Dimensions', '🌳 Types de bois'],
            'prix': ['💳 Financement 3x', '🔥 Promotions', '💎 Produits premium'],
            'default': ['🛋️ Canapés', '🚚 Livraison', '💰 Prix', '📞 Contact']
        };

        return suggestionMap[context] || suggestionMap.default;
    }
}

// =============================================
// INITIALISATION SIMPLIFIÉE ET ROBUSTE
// =============================================

function initFixedChatbot() {
    const elements = {
        button: document.getElementById('chatbotButton'),
        window: document.getElementById('chatbotWindow'),
        close: document.getElementById('chatbotClose'),
        messages: document.getElementById('chatbotMessages'),
        input: document.getElementById('chatbotInput'),
        send: document.getElementById('chatbotSend')
    };

    // Vérification que tous les éléments existent
    if (!elements.button || !elements.window) {
        console.error('Éléments du chatbot manquants');
        return;
    }

    const chatbot = new RobustChatbot();
    let isOpen = false;

    function toggleChatbot() {
        isOpen = !isOpen;
        elements.window.classList.toggle('active', isOpen);
        if (isOpen) {
            elements.input.focus();
            showWelcomeMessage();
        }
    }

    function showWelcomeMessage() {
        // Vider les messages existants sauf le premier
        const existingMessages = elements.messages.querySelectorAll('.message');
        if (existingMessages.length <= 1) {
            addMessage(`Bonjour ! Je suis Élise, votre conseillère déco chez Maison Harmonie. 🌟

Comment puis-je vous aider à embellir votre intérieur aujourd'hui ?`, 'bot');
            
            updateQuickActions(['🛋️ Canapés', '🚚 Livraison', '💰 Budget', '📞 Contact']);
        }
    }

    function addMessage(text, sender) {
        const messageElement = document.createElement('div');
        messageElement.className = `message ${sender}-message`;
        messageElement.innerHTML = `
            <div class="message-content">
                <div class="message-text">${text.replace(/\n/g, '<br>')}</div>
                <div class="message-time">${new Date().toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})}</div>
            </div>
        `;
        
        elements.messages.appendChild(messageElement);
        elements.messages.scrollTop = elements.messages.scrollHeight;
        
        // Animation
        setTimeout(() => {
            messageElement.classList.add('visible');
        }, 100);
    }

    function showTyping() {
        const typingElement = document.createElement('div');
        typingElement.className = 'typing-indicator';
        typingElement.id = 'typingIndicator';
        typingElement.innerHTML = `
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
        `;
        elements.messages.appendChild(typingElement);
        elements.messages.scrollTop = elements.messages.scrollHeight;
    }

    function hideTyping() {
        const typing = document.getElementById('typingIndicator');
        if (typing) typing.remove();
    }

    async function sendMessage() {
        const message = elements.input.value.trim();
        if (!message) return;

        // Ajouter message utilisateur
        addMessage(message, 'user');
        elements.input.value = '';
        
        // Désactiver input
        elements.input.disabled = true;
        elements.send.disabled = true;
        elements.send.textContent = '⏳';
        
        // Afficher typing
        showTyping();
        
        try {
            const response = await chatbot.processInput(message);
            
            hideTyping();
            
            // Petit délai pour un effet naturel
            setTimeout(() => {
                addMessage(response.response, 'bot');
                updateQuickActions(response.suggestions);
            }, 500);
            
        } catch (error) {
            console.error('Erreur chatbot:', error);
            hideTyping();
            
            setTimeout(() => {
                addMessage(`Désolée, je rencontre un petit souci technique. 😅 Mais je peux toujours vous aider ! 

Voici ce que je peux faire :
• Conseils sur nos produits
• Informations livraison
• Horaires et contact
• Questions sur les prix

Que souhaitez-vous savoir ?`, 'bot');
                updateQuickActions(['🛋️ Produits', '🚚 Livraison', '📞 Contact', '💰 Prix']);
            }, 500);
            
        } finally {
            // Réactiver input
            elements.input.disabled = false;
            elements.send.disabled = false;
            elements.send.textContent = '➤';
            elements.input.focus();
        }
    }

    function updateQuickActions(suggestions) {
        const container = document.querySelector('.quick-actions');
        if (!container) return;
        
        container.innerHTML = '';
        suggestions.forEach(suggestion => {
            const action = document.createElement('div');
            action.className = 'quick-action';
            action.textContent = suggestion;
            action.addEventListener('click', () => {
                elements.input.value = suggestion.replace(/[^a-zA-ZÀ-ÿ0-9\s]/g, '').trim();
                sendMessage();
            });
            container.appendChild(action);
        });
    }

    // Événements
    elements.button.addEventListener('click', toggleChatbot);
    elements.close.addEventListener('click', () => {
        isOpen = false;
        elements.window.classList.remove('active');
    });
    
    elements.send.addEventListener('click', sendMessage);
    elements.input.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    // Fermer en cliquant à l'extérieur
    document.addEventListener('click', (e) => {
        if (isOpen && 
            !elements.window.contains(e.target) && 
            !elements.button.contains(e.target)) {
            toggleChatbot();
        }
    });

    console.log('Chatbot initialisé avec succès');
}

// =============================================
// API-CHATBOT.PHP CORRIGÉ
// =============================================