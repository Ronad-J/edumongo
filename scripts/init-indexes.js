db = db.getSiblingDB("edumongo");

db.etudiants.createIndex({ email: 1 }, { unique: true });
db.formateurs.createIndex({ email: 1 }, { unique: true });
db.utilisateurs.createIndex({ email: 1 }, { unique: true });
db.formations.createIndex({ categorie: 1, statut: 1, prix: 1 });
db.formations.createIndex({ statut: 1, dateDebut: 1 });
db.inscriptions.createIndex({ etudiantId: 1, formationId: 1 }, { unique: true });
db.inscriptions.createIndex({ formationId: 1, statut: 1 });
