(function (window, document) {
    'use strict';

    var ORIGINAL_ATTR = 'data-i18n-original';
    var KEY_ATTR = 'data-i18n';
    var PLACEHOLDER_ATTR = 'data-i18n-placeholder';
    var TITLE_ATTR = 'data-i18n-title';

    function resolveLang(language) {
        language = String(language || '').toLowerCase().trim();

        if (language === 'hi' || language === 'hin' || language.indexOf('hindi') !== -1) {
            return 'hi';
        }
        if (language === 'te' || language === 'tel' || language.indexOf('telugu') !== -1) {
            return 'te';
        }
        if (language === 'ta' || language === 'tam' || language.indexOf('tamil') !== -1) {
            return 'ta';
        }

        return 'en';
    }

    function pack(en, hi, te, ta) {
        return { en: en, hi: hi || en, te: te || en, ta: ta || en };
    }

    var STRINGS = {
        nav: {
            dashboard: pack('Dashboard', 'डैशबोर्ड', 'డాష్‌బోర్డ్', 'டாஷ்போர்டு'),
            'company-setup': pack('Company Setup', 'कंपनी सेटअप', 'కంపెనీ సెటప్', 'நிறுவன அமைப்பு'),
            'general-ledger': pack('General Ledger', 'सामान्य खाता', 'జనరల్ లెడ్జర్', 'பொது கணக்கு'),
            vouchers: pack('Vouchers', 'वाउचर', 'వోచర్లు', 'வவுச்சர்கள்'),
            'accounts-payable': pack('Accounts Payable', 'देय खाते', 'చెల్లించవలసిన ఖాతాలు', 'செலுத்த வேண்டிய கணக்குகள்'),
            'accounts-receivable': pack('Accounts Receivable', 'प्राप्य खाते', 'స్వీకరించవలసిన ఖాతాలు', 'பெற வேண்டிய கணக்குகள்'),
            'banking-cash': pack('Banking & Cash', 'बैंकिंग और नकद', 'బ్యాంకింగ్ & నగదు', 'வங்கி & பணம்'),
            inventory: pack('Inventory', 'इन्वेंटरी', 'ఇన్వెంటరీ', 'சரக்கு'),
            assets: pack('Assets', 'संपत्ति', 'ఆస్తులు', 'சொத்துகள்'),
            'budget-controls': pack('Budget Controls', 'बजट नियंत्रण', 'బడ్జెట్ నియంత్రణ', 'பட்ஜெட் கட்டுப்பாடு'),
            'tax-management': pack('Tax Management', 'कर प्रबंधन', 'పన్ను నిర్వహణ', 'வரி மேலாண்மை'),
            'payroll-finance': pack('Payroll Finance', 'पेरोल वित्त', 'పేరోల్ ఫైనాన్స్', 'ஊதிய நிதி'),
            'financial-reports': pack('Financial Reports', 'वित्तीय रिपोर्ट', 'ఆర్థిక నివేదికలు', 'நிதி அறிக்கைகள்'),
            requests: pack('Requests', 'अनुरोध', 'అభ్యర్థనలు', 'கோரிக்கைகள்'),
            settings: pack('Settings', 'सेटिंग्स', 'సెట్టింగ్‌లు', 'அமைப்புகள்'),
            'roles-permissions': pack('Roles & Permissions', 'भूमिकाएँ और अनुमतियाँ', 'పాత్రలు & అనుమతులు', 'பாத்திரங்கள் & அனுமதிகள்'),
            'accounting-controls': pack('Accounting Controls', 'लेखांकन नियंत्रण', 'అకౌంటింగ్ నియంత్రణ', 'கணக்கியல் கட்டுப்பாடு')
        },
        section: {
            MAIN: pack('MAIN', 'मुख्य', 'ప్రధాన', 'முதன்மை'),
            'FINANCE OPERATIONS': pack('FINANCE OPERATIONS', 'वित्तीय संचालन', 'ఆర్థిక కార్యకలాపాలు', 'நிதி செயல்பாடுகள்'),
            'PLANNING & CONTROL': pack('PLANNING & CONTROL', 'योजना और नियंत्रण', 'ప్లానింగ్ & నియంత్రణ', 'திட்டமிடல் & கட்டுப்பாடு'),
            REPORTING: pack('REPORTING', 'रिपोर्टिंग', 'నివేదిక', 'அறிக்கை'),
            ADMINISTRATION: pack('ADMINISTRATION', 'प्रशासन', 'పరిపాలన', 'நிர்வாகம்'),
            OTHER: pack('OTHER', 'अन्य', 'ఇతర', 'மற்றவை')
        },
        ui: {
            'Finance & Accounting': pack('Finance & Accounting', 'वित्त और लेखांकन', 'ఫైనాన్స్ & అకౌంటింగ్', 'நிதி & கணக்கியல்'),
            'Fiscal Year': pack('Fiscal Year', 'वित्तीय वर्ष', 'ఆర్థిక సంవత్సరం', 'நிதி ஆண்டு'),
            Branch: pack('Branch', 'शाखा', 'శాఖ', 'கிளை'),
            'Search anywhere...': pack('Search anywhere...', 'कहीं भी खोजें...', 'ఎక్కడైనా శోధించండి...', 'எங்கும் தேடுங்கள்...'),
            Notifications: pack('Notifications', 'सूचनाएँ', 'నోటిఫికేషన్లు', 'அறிவிப்புகள்'),
            Preferences: pack('Preferences', 'प्राथमिकताएँ', 'ప్రాధాన్యతలు', 'விருப்பத்தேர்வுகள்'),
            'Go to Settings': pack('Go to Settings', 'सेटिंग्स पर जाएँ', 'సెట్టింగ్‌లకు వెళ్లండి', 'அமைப்புகளுக்கு செல்லவும்'),
            'Company Details': pack('Company Details', 'कंपनी विवरण', 'కంపెనీ వివరాలు', 'நிறுவன விவரங்கள்'),
            'Switch Company': pack('Switch Company', 'कंपनी बदलें', 'కంపెనీ మార్చండి', 'நிறுவனத்தை மாற்றவும்'),
            'View All Companies': pack('View All Companies', 'सभी कंपनियाँ देखें', 'అన్ని కంపెనీలు చూడండి', 'அனைத்து நிறுவனங்களும்'),
            Brand: pack('Brand', 'ब्रांड', 'బ్రాండ్', 'பிராண்ட்'),
            Email: pack('Email', 'ईमेल', 'ఇమెయిల్', 'மின்னஞ்சல்'),
            Phone: pack('Phone', 'फ़ोन', 'ఫోన్', 'தொலைப்பேசி'),
            Website: pack('Website', 'वेबसाइट', 'వెబ్‌సైట్', 'வலைத்தளம்'),
            Address: pack('Address', 'पता', 'చిరునామా', 'முகவரி'),
            'GST / Tax': pack('GST / Tax', 'जीएसटी / कर', 'GST / పన్ను', 'GST / வரி'),
            Settings: pack('Settings', 'सेटिंग्स', 'సెట్టింగ్‌లు', 'அமைப்புகள்'),
            'Changes apply instantly': pack('Changes apply instantly', 'बदलाव तुरंत लागू होते हैं', 'మార్పులు వెంటనే వర్తిస్తాయి', 'மாற்றங்கள் உடனடியாக பொருந்தும்'),
            Reset: pack('Reset', 'रीसेट', 'రీసెట్', 'மீட்டமை'),
            Appearance: pack('Appearance', 'दिखावट', 'దృశ్యం', 'தோற்றம்'),
            'Finance Settings': pack('Finance Settings', 'वित्त सेटिंग्स', 'ఫైనాన్స్ సెట్టింగ్‌లు', 'நிதி அமைப்புகள்'),
            Notifications: pack('Notifications', 'सूचनाएँ', 'నోటిఫికేషన్లు', 'அறிவிப்புகள்'),
            'Saved Summary': pack('Saved Summary', 'सहेजा सारांश', 'సేవ్ చేసిన సారాంశం', 'சேமிக்கப்பட்ட சுருக்கம்'),
            Language: pack('Language', 'भाषा', 'భాష', 'மொழி'),
            Timezone: pack('Timezone', 'समय क्षेत्र', 'టైమ్‌జోన్', 'நேர மண்டலம்'),
            'Date Format': pack('Date Format', 'दिनांक प्रारूप', 'తేదీ ఫార్మాట్', 'தேதி வடிவம்'),
            'Base Currency': pack('Base Currency', 'आधार मुद्रा', 'బేస్ కరెన్సీ', 'அடிப்படை நாணயம்'),
            'Financial Year Start': pack('Financial Year Start', 'वित्तीय वर्ष प्रारंभ', 'ఆర్థిక సంవత్సరం ప్రారంభం', 'நிதி ஆண்டு தொடக்கம்'),
            'Posting Mode': pack('Posting Mode', 'पोस्टिंग मोड', 'పోస్టింగ్ మోడ్', 'பதிவு முறை'),
            'Date & Time': pack('Date & Time', 'दिनांक और समय', 'తేదీ & సమయం', 'தேதி & நேரம்'),
            'Sample Amount': pack('Sample Amount', 'नमूना राशि', 'నమూనా మొత్తం', 'மாதிரி தொகை'),
            'Every option saves automatically and applies across the whole FinCore Finance ERP — no Save button needed.': pack(
                'Every option saves automatically and applies across the whole FinCore Finance ERP — no Save button needed.',
                'हर विकल्प स्वचालित रूप से सहेजा जाता है और पूरे FinCore Finance ERP में लागू होता है — Save बटन की जरूरत नहीं।',
                'ప్రతి ఎంపిక స్వయంచాలకంగా సేవ్ అవుతుంది మరియు మొత్తం FinCore Finance ERP లో వర్తిస్తుంది — Save బటన్ అవసరం లేదు.',
                'ஒவ்வொரு விருப்பமும் தானாக சேமிக்கப்பட்டு முழு FinCore Finance ERP-யிலும் பொருந்தும் — Save பொத்தான் தேவையில்லை.'
            ),
            'Appearance, finance defaults, notifications and saved preferences for the whole finance website.': pack(
                'Appearance, finance defaults, notifications and saved preferences for the whole finance website.',
                'दिखावट, वित्त डिफ़ॉल्ट, सूचनाएँ और पूरी वित्त वेबसाइट के लिए सहेजी प्राथमिकताएँ।',
                'దృశ్యం, ఫైనాన్స్ డిఫాల్ట్‌లు, నోటిఫికేషన్లు మరియు మొత్తం ఫైనాన్స్ వెబ్‌సైట్ కోసం సేవ్ చేసిన ప్రాధాన్యతలు.',
                'தோற்றம், நிதி இயல்புநிலைகள், அறிவிப்புகள் மற்றும் முழு நிதி வலைத்தளத்திற்கான சேமிக்கப்பட்ட விருப்பங்கள்.'
            ),
            'Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.': pack(
                'Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.',
                'मुद्रा, पोस्टिंग मोड, दिनांक प्रदर्शन और वित्तीय वर्ष डिफ़ॉल्ट जो वाउचर, रिपोर्ट और मॉड्यूल API में उपयोग होते हैं।',
                'వోచర్లు, నివేదికలు మరియు మాడ్యూల్ APIలలో ఉపయోగించే కరెన్సీ, పోస్టింగ్ మోడ్, తేదీ ప్రదర్శన మరియు ఆర్థిక సంవత్సరం డిఫాల్ట్‌లు.',
                'வவுச்சர்கள், அறிக்கைகள் மற்றும் மாட்யூல் APIகளில் பயன்படுத்தப்படும் நாணயம், பதிவு முறை, தேதி காட்சி மற்றும் நிதி ஆண்டு இயல்புநிலைகள்.'
            ),
            'Light and dark modes stay synced with the topbar theme control.': pack(
                'Light and dark modes stay synced with the topbar theme control.',
                'लाइट और डार्क मोड टॉपबार थीम नियंत्रण के साथ समन्वित रहते हैं।',
                'లైట్ మరియు డార్క్ మోడ్‌లు టాప్‌బార్ థీమ్ నియంత్రణతో సమకాలీకరించబడతాయి.',
                'லைட் மற்றும் டார்க் முறைகள் டாப்ப்பார் தீம் கட்டுப்பாட்டுடன் ஒத்திசைக்கப்படும்.'
            ),
            'Changes here apply instantly to the finance topbar, theme toggle, notification bell, and all finance modules.': pack(
                'Changes here apply instantly to the finance topbar, theme toggle, notification bell, and all finance modules.',
                'यहाँ के बदलाव तुरंत वित्त टॉपबार, थीम टॉगल, सूचना घंटी और सभी वित्त मॉड्यूल पर लागू होते हैं।',
                'ఇక్కడ మార్పులు వెంటనే ఫైనాన్స్ టాప్‌బార్, థీమ్ టాగిల్, నోటిఫికేషన్ బెల్ మరియు అన్ని ఫైనాన్స్ మాడ్యూల్‌లకు వర్తిస్తాయి.',
                'இங்குள்ள மாற்றங்கள் நிதி டாப்ப்பார், தீம் டாகгл், அறிவிப்பு மணி மற்றும் அனைத்து நிதி மாட்யூல்களிலும் உடனடியாக பொருந்தும்.'
            ),
            Light: pack('Light', 'लाइट', 'లైట్', 'லைட்'),
            'Clean professional workspace': pack('Clean professional workspace', 'साफ़ पेशेवर कार्यक्षेत्र', 'శుభ్రమైన ప్రొఫెషనల్ workspace', 'தெளிவான தொழில்முறை workspace'),
            Dark: pack('Dark', 'डार्क', 'డార్క్', 'டார்க்'),
            'Low-light finance workspace': pack('Low-light finance workspace', 'कम रोशनी वाला वित्त कार्यक्षेत्र', 'తక్కువ-light ఫైనాన్స్ workspace', 'குறைந்த-light நிதி workspace'),
            Refresh: pack('Refresh', 'रीफ़्रेश', 'రిఫ్రెష్', 'புதுப்பி'),
            Export: pack('Export', 'निर्यात', 'ఎగుమతి', 'ஏற்றுமதி'),
            Save: pack('Save', 'सहेजें', 'సేవ్', 'சேமி'),
            Cancel: pack('Cancel', 'रद्द करें', 'రద్దు', 'ரத்து'),
            Search: pack('Search', 'खोजें', 'శోధించండి', 'தேடு'),
            Loading: pack('Loading', 'लोड हो रहा है', 'లోడ్ అవుతోంది', 'ஏற்றுகிறது'),
            Admin: pack('Admin', 'व्यवस्थापक', 'అడ్మిన్', 'நிர்வாகி'),
            'Post to GL': pack('Post to GL', 'GL में पोस्ट करें', 'GLకు పోస్ట్ చేయండి', 'GL-க்கு பதிவு செய்'),
            'Add Record': pack('Add Record', 'रिकॉर्ड जोड़ें', 'రికార్డ్ జోడించండి', 'பதிவு சேர்'),
            Import: pack('Import', 'आयात', 'ఇంపోర్ట్', 'இறக்குமதி'),
            Export: pack('Export', 'निर्यात', 'ఎగుమతి', 'ஏற்றுமதி'),
            Edit: pack('Edit', 'संपादित', 'సవరించు', 'திருத்து'),
            Delete: pack('Delete', 'हटाएँ', 'తొలగించు', 'நீக்கு'),
            Duplicate: pack('Duplicate', 'डुप्लिकेट', 'నకలు', 'நகல்'),
            Previous: pack('Previous', 'पिछला', 'మునుపటి', 'முந்தைய'),
            Next: pack('Next', 'अगला', 'తదుపరి', 'அடுத்த'),
            'No database records found for the selected filters. Click Add Record or run the AP sample data SQL.': pack(
                'No database records found for the selected filters. Click Add Record or run the AP sample data SQL.',
                'चयनित फ़िल्टर के लिए कोई रिकॉर्ड नहीं मिला। Add Record पर क्लिक करें या AP sample SQL चलाएँ।',
                'ఎంచుకున్న ఫిల్టర్‌లకు రికార్డులు లేవు. Add Record క్లిక్ చేయండి.',
                'தேர்ந்தெடுத்த வடிகட்டிகளுக்கு பதிவுகள் இல்லை. Add Record கிளிக் செய்யவும்.'
            )
        },
        module: {
            'accounts-payable': pack('Accounts Payable', 'देय खाते', 'చెల్లించవలసిన ఖాతాలు', 'செலுத்த வேண்டிய கணக்குகள்'),
            'accounts-receivable': pack('Accounts Receivable', 'प्राप्य खाते', 'స్వీకరించవలసిన ఖాతాలు', 'பெற வேண்டிய கணக்குகள்'),
            inventory: pack('Inventory Finance', 'इन्वेंटरी वित्त', 'ఇన్వెంటరీ ఫైనాన్స్', 'சரக்கு நிதி'),
            assets: pack('Fixed Assets', 'स्थिर संपत्ति', 'స్థిర ఆస్తులు', 'நிலையான சொத்துகள்'),
            'payroll-finance': pack('Payroll Finance', 'पेरोल वित्त', 'పేరోల్ ఫైనాన్స్', 'ஊதிய நிதி'),
            'banking-cash': pack('Banking & Cash', 'बैंकिंग और नकद', 'బ్యాంకింగ్ & నగదు', 'வங்கி & பணம்'),
            'general-ledger': pack('General Ledger', 'सामान्य खाता', 'జనరల్ లెడ్జర్', 'பொது கணக்கு'),
            vouchers: pack('Vouchers', 'वाउचर', 'వోచర్లు', 'வவுச்சர்கள்'),
            'financial-reports': pack('Financial Reports', 'वित्तीय रिपोर्ट', 'ఆర్థిక నివేదికలు', 'நிதி அறிக்கைகள்'),
            'budget-controls': pack('Budget Controls', 'बजट नियंत्रण', 'బడ్జెట్ నియంత్రణ', 'பட்ஜெட் கட்டுப்பாடு')
        }
    };

    function lookup(key, lang) {
        lang = resolveLang(lang);
        key = String(key || '');
        var dot = key.indexOf('.');

        if (dot === -1) {
            return null;
        }

        var category = key.slice(0, dot);
        var name = key.slice(dot + 1);
        var bucket = STRINGS[category];

        if (!bucket) {
            return null;
        }

        var entry = bucket[name];

        if (!entry) {
            return null;
        }

        return entry[lang] || entry.en || null;
    }

    function rememberOriginal(el, prop, value) {
        var attr = ORIGINAL_ATTR + '-' + prop;

        if (!el.hasAttribute(attr)) {
            el.setAttribute(attr, value);
        }

        return el.getAttribute(attr);
    }

    function applyKeyToElement(el, key, lang) {
        if (!el || !key) {
            return;
        }

        var original = rememberOriginal(el, 'text', el.textContent);
        var translated = lookup(key, lang);

        if (!translated) {
            translated = original;
        }

        if (resolveLang(lang) === 'en') {
            el.textContent = original;
            return;
        }

        el.textContent = translated;
    }

    function applyAttributes(el, lang) {
        if (!el) {
            return;
        }

        var placeholderKey = el.getAttribute(PLACEHOLDER_ATTR);
        if (placeholderKey) {
            var originalPlaceholder = rememberOriginal(el, 'placeholder', el.getAttribute('placeholder') || '');
            var translatedPlaceholder = lookup(placeholderKey, lang) || lookup('ui.' + placeholderKey, lang);

            el.setAttribute(
                'placeholder',
                resolveLang(lang) === 'en' ? originalPlaceholder : (translatedPlaceholder || originalPlaceholder)
            );
        }

        var titleKey = el.getAttribute(TITLE_ATTR);
        if (titleKey) {
            var originalTitle = rememberOriginal(el, 'title', el.getAttribute('title') || '');
            var translatedTitle = lookup(titleKey, lang) || lookup('ui.' + titleKey, lang);

            el.setAttribute(
                'title',
                resolveLang(lang) === 'en' ? originalTitle : (translatedTitle || originalTitle)
            );
        }
    }

    function applyToContainer(language, root) {
        root = root || document;
        var lang = resolveLang(language);

        root.querySelectorAll('[' + KEY_ATTR + ']').forEach(function (el) {
            applyKeyToElement(el, el.getAttribute(KEY_ATTR), lang);
            applyAttributes(el, lang);
        });

        root.querySelectorAll('[' + PLACEHOLDER_ATTR + '], [' + TITLE_ATTR + ']').forEach(function (el) {
            applyAttributes(el, lang);
        });

        autoTranslateCommonText(root, lang);

        return lang;
    }

    var COMMON_TEXT = {
        'Add Record': 'ui.Add Record',
        'Import': 'ui.Import',
        'Export': 'ui.Export',
        'Refresh': 'ui.Refresh',
        'Save': 'ui.Save',
        'Cancel': 'ui.Cancel',
        'Previous': 'ui.Previous',
        'Next': 'ui.Next',
        'Post to GL': 'ui.Post to GL'
    };

    function autoTranslateCommonText(root, lang) {
        if (resolveLang(lang) === 'en') {
            return;
        }

        root.querySelectorAll('button, .ap-primary-btn, .ap-btn, label, th, .ap-section-title strong').forEach(function (el) {
            if (el.hasAttribute(KEY_ATTR)) {
                return;
            }
            var text = (el.textContent || '').trim();
            if (!text || !COMMON_TEXT[text]) {
                return;
            }
            var translated = lookup(COMMON_TEXT[text], lang);
            if (translated) {
                el.textContent = translated;
            }
        });
    }

    function syncTopbarTitle(language) {
        var title = document.getElementById('financeCurrentModule');
        var activeBtn = document.querySelector('[data-finance-route].is-active');

        if (!title || !activeBtn) {
            return;
        }

        var span = activeBtn.querySelector('[' + KEY_ATTR + ']');
        if (span) {
            title.textContent = span.textContent;
            return;
        }

        var slug = activeBtn.getAttribute('data-finance-route');
        var translated = lookup('nav.' + slug, language);
        if (translated) {
            title.textContent = translated;
        }
    }

    function applyLanguageClass(langCode) {
        var body = document.body;
        if (!body) {
            return;
        }

        body.classList.remove(
            'finance-lang-en',
            'finance-lang-hi',
            'finance-lang-te',
            'finance-lang-ta',
            'finance-lang-hindi',
            'finance-lang-telugu',
            'finance-lang-tamil'
        );
        body.classList.add('finance-lang-' + langCode);
    }

    function apply(language, root) {
        var langCode = applyToContainer(language, root || document);
        applyLanguageClass(langCode);
        syncTopbarTitle(language);

        if (document.documentElement) {
            document.documentElement.lang = langCode === 'en' ? 'en-IN' : langCode;
        }

        return langCode;
    }

    window.FinCoreI18n = {
        apply: apply,
        applyToContainer: applyToContainer,
        lookup: lookup,
        resolveLang: resolveLang,
        t: function (key, language) {
            return lookup(key, language) || lookup('ui.' + key, language) || key;
        }
    };
}(window, document));
