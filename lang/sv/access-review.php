<?php

return [

    'title' => 'Behörighetsgranskning :period: :app',

    'summary' => '{0} Inga användare har behörighet genom rollerna i den här granskningen.|{1} :count användare har behörighet. Granska användarens behörighet.|[2,*] :count användare har behörighet. Granska varje användares behörighet.',

    'partial' => 'Den här granskningen innehåller bara de roller som du granskar.',

    'steps' => [
        'needed' => 'Behöver personen fortfarande behörigheten? Leta efter personer som har slutat eller bytt uppdrag.',
        'correct' => 'Är varje roll rätt? Ge den lägsta behörighet som personen behöver.',
        'remove' => 'Ta bort behörigheter som inte stämmer.',
        'record' => 'Skriv varje beslut i den bifogade filen. Spara filen som dokumentation av granskningen.',
    ],

    'action' => 'Hantera användare',

    'heading' => ':name (:count)',
    'no_users' => 'Inga användare har den här rollen.',
    'more_users' => 'och :count till. Den bifogade filen innehåller alla användare.',

    'direct_permissions' => 'Rättigheter som användare har fått direkt',

    'unknown_roles' => 'Dessa roller finns i konfigurationen men existerar inte: :roles. Rätta konfigurationen.',
    'hidden_users' => '{1} :count användare till har behörighet men finns inte med i granskningen. Användaren är borttagen eller utelämnad, till exempel för att den är inaktiv. Kontrollera att användaren inte kan logga in.|[2,*] :count användare till har behörighet men finns inte med i granskningen. Användarna är borttagna eller utelämnade, till exempel för att de är inaktiva. Kontrollera att de inte kan logga in.',
    'excluded_roles' => 'Den här granskningen innehåller inte dessa roller: :roles.',

    'footer' => 'Skickat från :app (:environment) :date.',

    'columns' => [
        'type' => 'Typ',
        'access' => 'Behörighet',
        'user' => 'Användare',
        'user_id' => 'Användar-ID',
        'name' => 'Namn',
        'email' => 'E-post',
        'permissions' => 'Rättigheter',
        'decision' => 'Beslut',
        'comment' => 'Kommentar',
    ],

    'types' => [
        'role' => 'Roll',
        'permission' => 'Rättighet',
    ],

    'command' => [
        'full_review' => 'Hela granskningen',
        'sent' => 'Skickade ":title" med :count användare.',
        'not_sent' => 'Skickade inte ":title" med :count användare.',
    ],

    'yes' => 'Ja',
    'no' => 'Nej',

];
