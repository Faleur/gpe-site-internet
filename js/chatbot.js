/**
 * Chatbot Intelligent "Assistant GPE"
 * Conforme à la spécification D (Pages 41, 42, 43)
 */

/* Navigation multipage : traduit les anciennes ancres vers les pages du site */
function gpeNav(target) {
  const base = window.GPE_BASE || '';
  const slugs = ['gestion-de-la-politique-economique','finances-publiques','passation-des-marches-publics','ppp-et-infrastructures','energie-et-grands-projets','transports-logistique-corridors','numerique-ia-administration','mines-et-minerais-critiques','gouvernance-environnementale','intelligence-economique-ingenierie-financiere'];
  const map = {
    '#formations': 'formations.html', '#formations-certificats': 'formations.html#certificats',
    '#admissions': 'admission.html', '#partenaires': 'partenaires.html', '#contact': 'contact.html',
    '#newsletter': 'blog.html#newsletter'
  };
  let url = map[target];
  const m = /^#parcours-(\d+)/.exec(target);
  if (m && slugs[m[1] - 1]) url = 'formations/' + slugs[m[1] - 1] + '.html';
  window.location.href = base + (url || 'index.html');
}

class GPEChatbot {
  constructor() {
    this.isOpen = false;
    this.currentLang = localStorage.getItem('gpe_lang') || 'fr';
    this.sessionId = 'gpe_' + Math.random().toString(36).substring(2, 10);
    this.messages = [];
    this.initElements();
    this.bindEvents();
    this.setupProactivePrompt();
  }

  initElements() {
    // Bouton flottant
    const floatBtn = document.createElement('div');
    floatBtn.id = 'gpe-chatbot-launcher';
    floatBtn.className = 'gpe-chat-launcher';
    floatBtn.innerHTML = `
      <button class="gpe-chat-trigger" aria-label="Ouvrir l'assistant GPE" id="chatOpenBtn"><span class="gpe-trigger-ic"><svg class="gpe-robot" viewBox="0 0 120 150" aria-hidden="true"><defs><linearGradient id="gpeRbG1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3A5279"/><stop offset="1" stop-color="#1B2A41"/></linearGradient><linearGradient id="gpeRbB1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34496B"/><stop offset="1" stop-color="#1B2A41"/></linearGradient></defs><g class="gpe-rb-body"><line x1="60" y1="10" x2="60" y2="24" stroke="#1B2A41" stroke-width="4" stroke-linecap="round"/><circle cx="60" cy="8" r="5.5" fill="#D35145"/><rect x="16" y="22" width="88" height="72" rx="34" fill="url(#gpeRbG1)"/><rect x="25" y="38" width="70" height="32" rx="16" fill="#F5F2EB"/><circle cx="46" cy="54" r="9" fill="#fff"/><circle cx="74" cy="54" r="9" fill="#fff"/><circle class="gpe-rb-eye" cx="46" cy="55" r="5" fill="#1B2A41"/><circle class="gpe-rb-eye" cx="74" cy="55" r="5" fill="#1B2A41"/><circle cx="48" cy="52" r="1.8" fill="#fff"/><circle cx="76" cy="52" r="1.8" fill="#fff"/><path d="M50 78 Q60 88 70 78 Z" fill="#D35145"/><rect x="32" y="98" width="56" height="48" rx="22" fill="url(#gpeRbB1)"/><ellipse cx="92" cy="124" rx="9" ry="14" fill="#D35145"/></g><g class="gpe-rb-arm"><rect x="10" y="66" width="16" height="44" rx="8" fill="#2A3D5C"/><circle cx="18" cy="64" r="10" fill="#D35145"/></g></svg></span><span id="chatOpenLabel">Une question ?</span></button>
    `;
    document.body.appendChild(floatBtn);

    // Fenêtre du chatbot
    const chatModal = document.createElement('div');
    chatModal.id = 'gpe-chat-window';
    chatModal.className = 'gpe-chat-window hidden';
    chatModal.innerHTML = `
      <div class="gpe-chat-header">
        <div class="gpe-chat-title-group">
          <div class="gpe-chat-avatar gpe-avatar-robot">
            <span class="dot-status"></span><svg class="gpe-robot" viewBox="0 0 120 150" aria-hidden="true"><defs><linearGradient id="gpeRbG2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3A5279"/><stop offset="1" stop-color="#1B2A41"/></linearGradient><linearGradient id="gpeRbB2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34496B"/><stop offset="1" stop-color="#1B2A41"/></linearGradient></defs><g class="gpe-rb-body"><line x1="60" y1="10" x2="60" y2="24" stroke="#1B2A41" stroke-width="4" stroke-linecap="round"/><circle cx="60" cy="8" r="5.5" fill="#D35145"/><rect x="16" y="22" width="88" height="72" rx="34" fill="url(#gpeRbG2)"/><rect x="25" y="38" width="70" height="32" rx="16" fill="#F5F2EB"/><circle cx="46" cy="54" r="9" fill="#fff"/><circle cx="74" cy="54" r="9" fill="#fff"/><circle class="gpe-rb-eye" cx="46" cy="55" r="5" fill="#1B2A41"/><circle class="gpe-rb-eye" cx="74" cy="55" r="5" fill="#1B2A41"/><circle cx="48" cy="52" r="1.8" fill="#fff"/><circle cx="76" cy="52" r="1.8" fill="#fff"/><path d="M50 78 Q60 88 70 78 Z" fill="#D35145"/><rect x="32" y="98" width="56" height="48" rx="22" fill="url(#gpeRbB2)"/><ellipse cx="92" cy="124" rx="9" ry="14" fill="#D35145"/></g><g class="gpe-rb-arm"><rect x="10" y="66" width="16" height="44" rx="8" fill="#2A3D5C"/><circle cx="18" cy="64" r="10" fill="#D35145"/></g></svg>
          </div>
          <div>
            <div class="gpe-chat-title">Assistant GPE</div>
            <div class="gpe-chat-subtitle" id="chatStatusDesc">Réponses automatiques</div>
          </div>
        </div>
        <div class="gpe-chat-header-actions">
          <button class="chat-lang-btn" id="chatLangToggle" aria-label="Changer de langue"><span data-l="fr">FR</span><span data-l="en">EN</span></button>
          <button class="chat-close-btn" id="chatCloseBtn" aria-label="Fermer"><i class="fa fa-xmark"></i></button>
        </div>
      </div>
      <div class="gpe-chat-body" id="chatMessages">
        <!-- Messages injectés ici -->
      </div>
      <div class="gpe-chat-footer">
        <form id="chatForm" class="gpe-chat-input-form">
                    <input type="text" id="chatInput" placeholder="Posez votre question ici..." autocomplete="off" />
          <button type="submit" id="chatSendBtn" aria-label="Envoyer">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="22" y1="2" x2="11" y2="13"></line>
              <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
            </svg>
          </button>
        </form>
        <div class="gpe-chat-disclaimer">
          <i class="fa fa-circle-info" aria-hidden="true"></i><small id="chatDisclaimer">Assistant automatique : pour une décision officielle, adressez-vous au service des admissions.</small>
        </div>
      </div>
    `;
    document.body.appendChild(chatModal);

    this.windowEl = chatModal;
    this.messagesContainer = document.getElementById('chatMessages');
    this.inputEl = document.getElementById('chatInput');
    this.formEl = document.getElementById('chatForm');
    this.hintEl = document.getElementById('chatBubbleHint');
    this.langToggleBtn = document.getElementById('chatLangToggle');

    this.renderWelcomeScreen();
    this.updateTexts();
  }

  bindEvents() {
    document.getElementById('chatOpenBtn').addEventListener('click', () => this.toggle());
    document.getElementById('chatCloseBtn').addEventListener('click', () => this.close());

    this.formEl.addEventListener('submit', (e) => {
      e.preventDefault();
      const text = this.inputEl.value.trim();
      if (!text) return;
      this.handleUserMessage(text);
      this.inputEl.value = '';
    });

    this.langToggleBtn.addEventListener('click', () => {
      const nextLang = this.currentLang === 'fr' ? 'en' : 'fr';
      if (typeof window.switchLanguage === 'function') {
        window.switchLanguage(nextLang);
      } else {
        this.setLanguage(nextLang);
      }
    });
  }

  setLanguage(lang) {
    this.currentLang = lang;
    localStorage.setItem('gpe_lang', this.currentLang);
    this.updateTexts();
  }

  setupProactivePrompt() {
    // Invitation discrète après 20s (Spécification D2)
    setTimeout(() => {
      if (!this.isOpen) {
        if (this.hintEl) {
          this.hintEl.querySelector('.hint-text').textContent = 
            this.currentLang === 'fr' ? "Une question sur ce parcours ?" : "A question about this programme?";
          this.hintEl.classList.add('visible');
        }
      }
    }, 20000);
  }

  toggle() {
    if (this.isOpen) {
      this.close();
    } else {
      this.open();
    }
  }

  open() {
    this.isOpen = true;
    this.windowEl.classList.remove('hidden');
    document.body.classList.add('gpe-chat-open');
    const ob = document.getElementById('chatOpenBtn'); if (ob) ob.classList.add('is-open');
    if (this.hintEl) this.hintEl.classList.remove('visible');
    this.inputEl.focus();
  }

  close() {
    this.isOpen = false;
    this.windowEl.classList.add('hidden');
    document.body.classList.remove('gpe-chat-open');
    const ob = document.getElementById('chatOpenBtn'); if (ob) ob.classList.remove('is-open');
  }

  updateTexts() {
    const isFr = this.currentLang === 'fr';
    this.langToggleBtn && this.langToggleBtn.querySelectorAll('[data-l]').forEach(el => el.classList.toggle('on', el.dataset.l === this.currentLang));
    this.inputEl.placeholder = isFr ? "Posez votre question ici..." : "Type your question here...";
    document.getElementById('chatStatusDesc').textContent = isFr ? "Réponses automatiques" : "Automatic answers";
    const ol = document.getElementById('chatOpenLabel'); if (ol) ol.textContent = isFr ? "Une question ?" : "A question?";
    document.getElementById('chatDisclaimer').textContent = isFr 
      ? "Assistant automatique : pour une décision officielle, adressez-vous au service des admissions."
      : "Automated assistant: for official admission decisions, please contact admissions.";
    
    if (this.messages.length === 0) {
      this.renderWelcomeScreen();
    }
  }

  renderWelcomeScreen() {
    this.messagesContainer.innerHTML = '';
    const isFr = this.currentLang === 'fr';

    const welcomeMsg = isFr 
      ? "Bonjour, je suis l'assistant du GPE. Je réponds à vos questions sur les formations, les admissions et les partenariats, en français ou en anglais."
      : "Hello, I am the GPE Assistant. I answer your questions regarding programmes, admissions, and partnerships, in French or English.";

    this.addBotMessage(welcomeMsg, [
      { label: isFr ? "Les 10 parcours" : "The 10 tracks", action: () => gpeNav('#formations') },
      { label: isFr ? "Candidater" : "Apply", action: () => gpeNav('#admissions') },
      { label: isFr ? "Certificats exécutifs" : "Executive certificates", action: () => gpeNav('#formations-certificats') },
      { label: isFr ? "Devenir partenaire" : "Become a partner", action: () => gpeNav('#partenaires') },
      { label: isFr ? "Parler à une personne" : "Speak with someone", action: () => this.handleHandoff() }
    ]);
  }

  addUserMessage(text) {
    const div = document.createElement('div');
    div.className = 'chat-bubble chat-bubble-user';
    div.textContent = text;
    this.messagesContainer.appendChild(div);
    this.scrollToBottom();
  }

  addBotMessage(text, actions = []) {
    const msgWrapper = document.createElement('div');
    msgWrapper.className = 'chat-bubble-wrapper';

    const av = document.createElement('span');
    av.className = 'chat-bot-av';
    av.setAttribute('aria-hidden', 'true');
    av.innerHTML = '<svg class="gpe-robot gpe-robot-still" viewBox="0 0 120 150" aria-hidden="true"><defs><linearGradient id="gpeRbG3" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3A5279"/><stop offset="1" stop-color="#1B2A41"/></linearGradient><linearGradient id="gpeRbB3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34496B"/><stop offset="1" stop-color="#1B2A41"/></linearGradient></defs><g class="gpe-rb-body"><line x1="60" y1="10" x2="60" y2="24" stroke="#1B2A41" stroke-width="4" stroke-linecap="round"/><circle cx="60" cy="8" r="5.5" fill="#D35145"/><rect x="16" y="22" width="88" height="72" rx="34" fill="url(#gpeRbG3)"/><rect x="25" y="38" width="70" height="32" rx="16" fill="#F5F2EB"/><circle cx="46" cy="54" r="9" fill="#fff"/><circle cx="74" cy="54" r="9" fill="#fff"/><circle class="gpe-rb-eye" cx="46" cy="55" r="5" fill="#1B2A41"/><circle class="gpe-rb-eye" cx="74" cy="55" r="5" fill="#1B2A41"/><circle cx="48" cy="52" r="1.8" fill="#fff"/><circle cx="76" cy="52" r="1.8" fill="#fff"/><path d="M50 78 Q60 88 70 78 Z" fill="#D35145"/><rect x="32" y="98" width="56" height="48" rx="22" fill="url(#gpeRbB3)"/><ellipse cx="92" cy="124" rx="9" ry="14" fill="#D35145"/></g><g class="gpe-rb-arm"><rect x="10" y="66" width="16" height="44" rx="8" fill="#2A3D5C"/><circle cx="18" cy="64" r="10" fill="#D35145"/></g></svg>';
    msgWrapper.appendChild(av);

    const div = document.createElement('div');
    div.className = 'chat-bubble chat-bubble-bot';
    div.innerHTML = text.replace(/\n/g, '<br>');
    msgWrapper.appendChild(div);

    if (actions && actions.length > 0) {
      const actionsDiv = document.createElement('div');
      actionsDiv.className = 'chat-actions-pills';
      const lbl = document.createElement('span');
      lbl.className = 'chat-actions-label';
      lbl.textContent = this.currentLang === 'fr' ? 'Suggestions' : 'Suggestions';
      actionsDiv.appendChild(lbl);

      actions.forEach(act => {
        const btn = document.createElement('button');
        btn.className = 'chat-action-pill';
        btn.textContent = act.label;
        btn.addEventListener('click', () => {
          if (typeof act.action === 'function') {
            act.action();
          } else if (act.type === 'track') {
            gpeNav('#parcours-' + act.target);
            this.close();
          } else if (act.type === 'link') {
            gpeNav(act.target);
            this.close();
          } else if (act.type === 'contact') {
            gpeNav('#contact');
            this.close();
          } else if (act.type === 'tel') {
            window.location.href = `tel:${act.target}`;
          }
        });
        actionsDiv.appendChild(btn);
      });
      msgWrapper.appendChild(actionsDiv);
    }

    this.messagesContainer.appendChild(msgWrapper);
    this.scrollToBottom();
  }

  scrollToBottom() {
    this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
  }

  async handleUserMessage(userText) {
    this.addUserMessage(userText);

    // Indicateur de frappe
    const typing = document.createElement('div');
    typing.className = 'chat-typing';
    typing.innerHTML = '<span></span><span></span><span></span>';
    this.messagesContainer.appendChild(typing);
    this.scrollToBottom();

    try {
      // Appel à l'API WAMP PHP
      const res = await fetch((window.GPE_BASE || '') + 'api/chatbot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          message: userText,
          lang: this.currentLang,
          session_id: this.sessionId
        })
      });

      if (res.ok) {
        const json = await res.json();
        typing.remove();
        if (json.success && json.data) {
          const acts = (json.data.actions || []).map(a => ({
            label: a.label,
            action: () => {
              if (a.type === 'track') {
                gpeNav('#parcours-' + a.target);
                this.close();
              } else if (a.type === 'link') {
                gpeNav(a.target);
                this.close();
              } else if (a.type === 'contact') {
                gpeNav('#contact');
                this.close();
              } else if (a.type === 'tel') {
                window.location.href = `tel:${a.target}`;
              }
            }
          }));
          this.addBotMessage(json.data.reply, acts);
          return;
        }
      }
    } catch (err) {
      console.warn("WAMP backend indisponible, utilisation du moteur JS embarqué", err);
    }

    // Moteur de secours local si WAMP n'est pas actif
    typing.remove();
    this.handleLocalFallback(userText);
  }

  handleLocalFallback(text) {
    const isEn = this.currentLang === 'en' || /\b(the|is|fees|how|program|apply)\b/i.test(text);
    const lower = text.toLowerCase();

    if (/budget|dépense|finances? publiques?/i.test(lower)) {
      this.addBotMessage(
        isEn ? "Track 2, Public Finance and Programme-based Budgeting, corresponds to your duties: MTEF, performance plans, and expenditure controls."
             : "Le parcours 2, Finances publiques et gestion budgétaire par programme, correspond à votre métier : budget-programme, PAP-CDMT, exécution et contrôle budgétaires.",
        [
          { label: isEn ? "View Track 2" : "Voir le parcours 2", action: () => { gpeNav('#parcours-2'); this.close(); } },
          { label: isEn ? "Apply" : "Candidater", action: () => { gpeNav('#admissions'); this.close(); } }
        ]
      );
    } else if (/dess|passerelle|ancien/i.test(lower)) {
      this.addBotMessage(
        isEn ? "Yes. DESS holders can obtain the Master's degree through an academic bridge: credit validation in digital & AI or prior experience recognition."
             : "Oui. Les titulaires du DESS peuvent obtenir le grade de master par une passerelle : un complément de crédits, notamment en IA et numérique, ou une validation des acquis de l'expérience.",
        [
          { label: isEn ? "View Bridge" : "Voir la passerelle", action: () => { gpeNav('#admissions'); this.close(); } },
          { label: isEn ? "Write to admissions" : "Écrire aux admissions", action: () => this.handleHandoff() }
        ]
      );
    } else if (/co[uû]t|prix|frais|tarif|combien|fees|cost/i.test(lower)) {
      this.addBotMessage(
        isEn ? "The fee schedule will be published at the opening of applications, featuring differentiated rates for public, private and international candidates."
             : "La grille des frais sera publiée à l'ouverture des candidatures, avec des tarifs différenciés pour le secteur public, le secteur privé et les candidats internationaux. Voulez-vous être prévenu dès sa publication ?",
        [
          { label: isEn ? "Notify me" : "Oui, me prévenir", action: () => { gpeNav('#newsletter'); this.close(); } },
          { label: isEn ? "View scholarships" : "Voir les bourses", action: () => { gpeNav('#admissions'); this.close(); } }
        ]
      );
    } else if (/parler|humain|secrétariat|téléphone|human|speak/i.test(lower)) {
      this.handleHandoff();
    } else {
      this.addBotMessage(
        isEn ? "The GPE trains senior leaders across 10 specialized master tracks. Feel free to explore our tracks or get in touch with our admissions office."
             : "Le GPE forme les cadres qui conçoivent et pilotent les politiques économiques à travers 10 parcours de spécialisation. N'hésitez pas à consulter nos programmes ou nous contacter.",
        [
          { label: isEn ? "The 10 tracks" : "Les 10 parcours", action: () => { gpeNav('#formations'); this.close(); } },
          { label: isEn ? "Contact us" : "Nous contacter", action: () => { gpeNav('#contact'); this.close(); } }
        ]
      );
    }
  }

  handleHandoff() {
    const isEn = this.currentLang === 'en';
    const msg = isEn
      ? "Certainly. Our secretariat is available Monday through Friday during office hours at +243 817 357 263 or via secretariat@gpekinshasa.cd. I can also forward your message right away."
      : "Bien sûr. Le secrétariat répond du lundi au vendredi, aux heures de bureau, au +243 817 357 263 ou à secretariat@gpekinshasa.cd. Je peux aussi vous orienter vers notre formulaire de contact.";

    this.addBotMessage(msg, [
      { label: isEn ? "Send a message" : "Transmettre mon message", action: () => { gpeNav('#contact'); this.close(); } },
      { label: isEn ? "Call +243 817 357 263" : "Appeler +243 817 357 263", action: () => window.location.href = 'tel:+243817357263' }
    ]);
  }
}

// Initialisation globale
document.addEventListener('DOMContentLoaded', () => {
  window.gpeChatbot = new GPEChatbot();
});
