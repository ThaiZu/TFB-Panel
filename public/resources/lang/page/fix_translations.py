#!/usr/bin/env python3
import json
import os
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
def load_json(path):
    with open(path, "r", encoding="utf-8") as f:
        return json.load(f)
def save_json(path, data):
    with open(path, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
        f.write("\n")
    print(f"  Saved: {path}")
# 1. Add missing keys to order.json (en, fr, it, nl)
ORDER_MISSING = {
    "en": {
        "archive": "Archive",
        "archive_order_confirm": "Are you sure you want to archive this order?",
        "select_supplier": "Select supplier",
    },
    "fr": {
        "archive": "Archiver",
        "archive_order_confirm": "Êtes-vous sûr de vouloir archiver cette commande ?",
        "select_supplier": "Sélectionner le fournisseur",
    },
    "it": {
        "archive": "Archivia",
        "archive_order_confirm": "Sei sicuro di voler archiviare questo ordine?",
        "select_supplier": "Seleziona fornitore",
    },
    "nl": {
        "archive": "Archiveren",
        "archive_order_confirm": "Weet u zeker dat u deze bestelling wilt archiveren?",
        "select_supplier": "Selecteer leverancier",
    },
}
print("=== Fixing order.json ===")
for lang, keys in ORDER_MISSING.items():
    path = os.path.join(BASE_DIR, lang, "order.json")
    data = load_json(path)
    for k, v in keys.items():
        if k not in data:
            data[k] = v
            print(f"  [{lang}/order.json] Added key '{k}' = '{v}'")
    save_json(path, data)
# 2. Add missing key 'all' to nl/product.json
print("\n=== Fixing nl/product.json ===")
nl_product_path = os.path.join(BASE_DIR, "nl", "product.json")
nl_product = load_json(nl_product_path)
if "all" not in nl_product:
    nl_product["all"] = "Alle"
    print("  [nl/product.json] Added key 'all' = 'Alle'")
save_json(nl_product_path, nl_product)
# 3. Create missing pwa.json for fr, it, nl
PWA_TRANSLATIONS = {
    "fr": {
        "active": "Actif",
        "basic_data": "Données de base",
        "cancel": "Annuler",
        "competencies": "Compétences",
        "competencies_owned": "Compétences acquises",
        "cost_breakdown": "Structure des coûts",
        "date_from": "Date de début",
        "date_to": "Date de fin",
        "email": "E-mail",
        "employee": "Employé",
        "employee_cost": "Employés",
        "employee_not_found": "Employé introuvable.",
        "employees_list": "Employés",
        "error": "Erreur",
        "error_loading": "Échec du chargement des données.",
        "fill_required_fields": "Veuillez remplir tous les champs obligatoires.",
        "full_statistics": "Statistiques complètes",
        "historical": "Données historiques",
        "hours": "h",
        "inactive": "Inactif",
        "income": "Revenus",
        "login": "Connexion",
        "logout": "Déconnexion",
        "margin": "Marge",
        "material_cost": "Matières",
        "name": "Nom et prénom",
        "nav_dashboard": "Ventes",
        "nav_me": "Profil",
        "nav_schedule": "Planning",
        "nav_shop": "Boutique",
        "nav_tasks": "Tâches",
        "no_competencies_defined": "Aucune compétence n'a encore été définie.",
        "no_data_for_day": "Aucune donnée de vente pour le jour sélectionné.",
        "no_employees": "Aucun employé trouvé.",
        "no_shifts": "Aucun quart cette semaine.",
        "people": "personnes",
        "phone": "Téléphone",
        "previous_day": "Jour précédent",
        "profit": "Bénéfice",
        "profile_not_found": "Impossible de charger le profil.",
        "save": "Enregistrer",
        "saved": "Enregistré.",
        "select": "Sélectionner",
        "shifts": "Quarts",
        "shifts_list": "Liste des quarts",
        "shop_cost": "Boutique",
        "shop_name": "Boutique",
        "shop_not_found": "Impossible de charger les données de la boutique.",
        "tax": "Taxe",
        "tasks_coming_soon": "Module en préparation",
        "tasks_info_desc": "Aperçu des tâches quotidiennes, statuts d'achèvement, filtres et résumés pour votre boutique.",
        "tasks_info_title": "Qu'est-ce qui sera disponible ?",
        "tasks_placeholder_desc": "La fonctionnalité de gestion des tâches sera disponible dans la prochaine version.",
        "tasks_placeholder_title": "Module de tâches",
        "team": "Équipe",
        "this_week": "Cette semaine",
        "time_from": "Heure de début",
        "time_to": "Heure de fin",
        "today": "Aujourd'hui",
        "total": "Total",
        "total_cost": "Coûts",
        "total_hours": "Heures",
        "transactions": "transactions",
        "view_all_employees": "Voir tout le personnel",
        "add_shift": "Ajouter un quart",
        "loading": "Chargement…",
        "employees": "Personnes",
        "add": "Ajouter"
    },
    "it": {
        "active": "Attivo",
        "basic_data": "Dati di base",
        "cancel": "Annulla",
        "competencies": "Competenze",
        "competencies_owned": "Competenze acquisite",
        "cost_breakdown": "Struttura dei costi",
        "date_from": "Data di inizio",
        "date_to": "Data di fine",
        "email": "E-mail",
        "employee": "Dipendente",
        "employee_cost": "Dipendenti",
        "employee_not_found": "Dipendente non trovato.",
        "employees_list": "Dipendenti",
        "error": "Errore",
        "error_loading": "Impossibile caricare i dati.",
        "fill_required_fields": "Si prega di compilare tutti i campi obbligatori.",
        "full_statistics": "Statistiche complete",
        "historical": "Dati storici",
        "hours": "h",
        "inactive": "Inattivo",
        "income": "Ricavi",
        "login": "Accesso",
        "logout": "Esci",
        "margin": "Margine",
        "material_cost": "Materiali",
        "name": "Nome e cognome",
        "nav_dashboard": "Vendite",
        "nav_me": "Profilo",
        "nav_schedule": "Turni",
        "nav_shop": "Negozio",
        "nav_tasks": "Attività",
        "no_competencies_defined": "Non sono ancora state definite competenze.",
        "no_data_for_day": "Nessun dato di vendita per il giorno selezionato.",
        "no_employees": "Nessun dipendente trovato.",
        "no_shifts": "Nessun turno in questa settimana.",
        "people": "persone",
        "phone": "Telefono",
        "previous_day": "Giorno precedente",
        "profit": "Profitto",
        "profile_not_found": "Impossibile caricare il profilo.",
        "save": "Salva",
        "saved": "Salvato.",
        "select": "Seleziona",
        "shifts": "Turni",
        "shifts_list": "Lista turni",
        "shop_cost": "Negozio",
        "shop_name": "Negozio",
        "shop_not_found": "Impossibile caricare i dati del negozio.",
        "tax": "Tassa",
        "tasks_coming_soon": "Modulo in preparazione",
        "tasks_info_desc": "Panoramica delle attività giornaliere, stati di completamento, filtri e riepiloghi per il tuo negozio.",
        "tasks_info_title": "Cosa sarà disponibile?",
        "tasks_placeholder_desc": "La funzionalità di gestione delle attività sarà disponibile nella prossima versione.",
        "tasks_placeholder_title": "Modulo attività",
        "team": "Team",
        "this_week": "Questa settimana",
        "time_from": "Ora di inizio",
        "time_to": "Ora di fine",
        "today": "Oggi",
        "total": "Totale",
        "total_cost": "Costi",
        "total_hours": "Ore",
        "transactions": "transazioni",
        "view_all_employees": "Visualizza tutto il personale",
        "add_shift": "Aggiungi turno",
        "loading": "Caricamento…",
        "employees": "Persone",
        "add": "Aggiungi"
    },
    "nl": {
        "active": "Actief",
        "basic_data": "Basisgegevens",
        "cancel": "Annuleren",
        "competencies": "Competenties",
        "competencies_owned": "Verworven competenties",
        "cost_breakdown": "Kostenstructuur",
        "date_from": "Datum van",
        "date_to": "Datum tot",
        "email": "E-mail",
        "employee": "Medewerker",
        "employee_cost": "Medewerkers",
        "employee_not_found": "Medewerker niet gevonden.",
        "employees_list": "Medewerkers",
        "error": "Fout",
        "error_loading": "Gegevens laden mislukt.",
        "fill_required_fields": "Vul alle verplichte velden in.",
        "full_statistics": "Volledige statistieken",
        "historical": "Historische gegevens",
        "hours": "u",
        "inactive": "Inactief",
        "income": "Omzet",
        "login": "Inloggen",
        "logout": "Uitloggen",
        "margin": "Marge",
        "material_cost": "Materialen",
        "name": "Naam",
        "nav_dashboard": "Verkoop",
        "nav_me": "Profiel",
        "nav_schedule": "Rooster",
        "nav_shop": "Winkel",
        "nav_tasks": "Taken",
        "no_competencies_defined": "Er zijn nog geen competenties gedefinieerd.",
        "no_data_for_day": "Geen verkoopgegevens voor de geselecteerde dag.",
        "no_employees": "Geen medewerkers gevonden.",
        "no_shifts": "Geen diensten deze week.",
        "people": "personen",
        "phone": "Telefoon",
        "previous_day": "Vorige dag",
        "profit": "Winst",
        "profile_not_found": "Profiel kon niet worden geladen.",
        "save": "Opslaan",
        "saved": "Opgeslagen.",
        "select": "Selecteer",
        "shifts": "Diensten",
        "shifts_list": "Lijst van diensten",
        "shop_cost": "Winkel",
        "shop_name": "Winkel",
        "shop_not_found": "Winkelgegevens konden niet worden geladen.",
        "tax": "Belasting",
        "tasks_coming_soon": "Module in voorbereiding",
        "tasks_info_desc": "Overzicht van dagelijkse taken, voltooiingsstatus, filters en samenvattingen voor uw winkel.",
        "tasks_info_title": "Wat wordt er beschikbaar?",
        "tasks_placeholder_desc": "De functie voor taakbeheer zal beschikbaar zijn in de volgende versie.",
        "tasks_placeholder_title": "Takenmodule",
        "team": "Team",
        "this_week": "Deze week",
        "time_from": "Tijd van",
        "time_to": "Tijd tot",
        "today": "Vandaag",
        "total": "Totaal",
        "total_cost": "Kosten",
        "total_hours": "Uren",
        "transactions": "transacties",
        "view_all_employees": "Bekijk al het personeel",
        "add_shift": "Dienst toevoegen",
        "loading": "Laden…",
        "employees": "Personen",
        "add": "Toevoegen"
    },
}
print("\n=== Creating missing pwa.json files ===")
for lang, translations in PWA_TRANSLATIONS.items():
    path = os.path.join(BASE_DIR, lang, "pwa.json")
    if not os.path.exists(path):
        save_json(path, translations)
        print(f"  Created {lang}/pwa.json with {len(translations)} keys")
    else:
        print(f"  {lang}/pwa.json already exists — skipping")
# Final verification
print("\n=== Verification ===")
ref_dir = os.path.join(BASE_DIR, "pl")
langs = ["en", "fr", "it", "nl"]
ref_files = [f for f in os.listdir(ref_dir) if f.endswith(".json")]
all_ok = True
for fname in sorted(ref_files):
    ref_path = os.path.join(ref_dir, fname)
    with open(ref_path, "r", encoding="utf-8") as f:
        ref_data = json.load(f)
    ref_keys = set(ref_data.keys())
    for lang in langs:
        lang_path = os.path.join(BASE_DIR, lang, fname)
        if not os.path.exists(lang_path):
            print(f"  MISSING FILE: {lang}/{fname}")
            all_ok = False
            continue
        with open(lang_path, "r", encoding="utf-8") as f:
            lang_data = json.load(f)
        lang_keys = set(lang_data.keys())
        missing = ref_keys - lang_keys
        if missing:
            print(f"  STILL MISSING in {lang}/{fname}: {sorted(missing)}")
            all_ok = False
if all_ok:
    print("  All files and keys are in sync!")
