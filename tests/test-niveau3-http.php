<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Bungalows\Base;

// Démarre un serveur dédié avec une base temporaire, sans modifier la base du TP.
$racine = dirname(__DIR__);
$fichier = tempnam(sys_get_temp_dir(),'bungalows-http-');
$journal = tempnam(sys_get_temp_dir(),'bungalows-log-');
if ($fichier === false || $journal === false) { throw new RuntimeException('Fichier temporaire indisponible.'); }
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if ($socket === false) { throw new RuntimeException('Port indisponible.'); }
$adresse = stream_socket_get_name($socket,false);
fclose($socket);
$url = 'http://'.$adresse;
$ancien = getenv('BUNGALOWS_DB_PATH');
putenv('BUNGALOWS_DB_PATH='.$fichier);
$proc = null; $db = null; $ok = $total = 0;

function requete(string $url, ?array $champs=null): string {
    $opts=['method'=>$champs===null?'GET':'POST','ignore_errors'=>true,'timeout'=>5];
    if ($champs!==null) {
        $opts['header']="Content-Type: application/x-www-form-urlencoded\r\n";
        $opts['content']=http_build_query($champs);
    }
    $html=@file_get_contents($url,false,stream_context_create(['http'=>$opts]));
    if ($html===false || !preg_match('~HTTP/\S+ 200(?: |$)~',$http_response_header[0]??'')
        || preg_match('~(?:Fatal error|Warning|Parse error):~i',$html)) {
        throw new RuntimeException('Réponse HTTP inattendue : '.$url.' '.($http_response_header[0]??''));
    }
    return $html;
}
function test(string $nom,bool $bon): void {
    global $ok,$total; ++$total; $ok+=(int)$bon; echo ($bon?'OK':'ECHEC')." - $nom\n";
}
try {
    $db = Base::ouvrir();
    $proc = proc_open([PHP_BINARY,'-S',$adresse,'-t',$racine.'/public'],
        [0=>['pipe','r'],1=>['file',$journal,'a'],2=>['file',$journal,'a']],$pipes,$racine);
    if (!is_resource($proc)) { throw new RuntimeException('Impossible de démarrer le serveur PHP.'); }
    fclose($pipes[0]);
    $pret=false;
    for ($i=0;$i<50;$i++) {
        try { requete($url.'/'); $pret=true; break; } catch (RuntimeException $e) { usleep(100000); }
    }
    if (!$pret) { throw new RuntimeException('Serveur non disponible.'); }
    $s=['id_bungalow'=>'2','nom_client'=>'Client test','email'=>'inconnu@exemple.mg',
        'arrivee'=>'2027-08-10','depart'=>'2027-08-15','adultes'=>'2','enfants'=>'0','jour'=>'2026-12-18'];
    $avant=(int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    $html=requete($url.'/devis',$s);
    test('Devis sans écriture et bouton Réserver',str_contains($html,'action="/reserver"') && (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===$avant);
    $html=requete($url.'/reserver',$s+['net'=>1,'taxe'=>1,'verse'=>1]);
    $r=$db->query('SELECT * FROM reservation ORDER BY id DESC LIMIT 1')->fetch();
    $id=(int)$r['id'];
    test('Réservation confirmée et montants serveur',str_contains($html,'Réservation confirmée') && $r['net']===1458000 && $r['taxe']===20000 && $r['verse']===438000);
    $html=requete($url.'/reserver',$s);
    test('Double demande refusée',str_contains($html,'Réservation refusée') && (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===$avant+1);
    $html=requete($url.'/annuler/'.$id,['jour'=>'2027-07-28']);
    $r=$db->query('SELECT * FROM reservation WHERE id='.$id)->fetch();
    test('Annulation persistée et reste dû affiché',str_contains($html,'Réservation annulée') && str_contains($html,'582 600 Ar')
        && $r['statut']==='ANNULEE' && $r['penalite']===1020600 && $r['remboursement']===0 && $r['annulee_le']==='2027-07-28');
    $html=requete($url.'/annuler/'.$id,['jour'=>'2027-07-29']);
    test('Seconde annulation refusée',str_contains($html,'Réservation déjà annulée'));
    $html=requete($url.'/annuler/999999',['jour'=>'2027-07-29']);
    test('Identifiant inconnu refusé',str_contains($html,'Réservation inconnue'));
    $html=requete($url.'/annuler/3',['jour'=>'2027-01-14']);
    test('Séjour terminé refusé',str_contains($html,'Séjour terminé'));
    $html=requete($url.'/reserver',['jour'=>'2027-07-28']+$s);
    test('Même séjour à nouveau réservé',str_contains($html,'Réservation confirmée') && (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===$avant+2);
    $html=requete($url.'/reserver',['arrivee'=>'2027-02-30']+$s);
    test('Date impossible refusée',str_contains($html,'Date d’arrivée invalide'));
    $html=requete($url.'/disponibilite',['id_bungalow'=>'1','nuits'=>'2','debut'=>'2027-01-10','jour'=>'2026-12-18']);
    test('Bonus A dans la page',str_contains($html,'Prochaine arrivée libre : 2027-01-16'));
    $html=requete($url.'/disponibilite',['id_bungalow'=>'99','nuits'=>'2','debut'=>'2027-01-10']);
    test('Bonus A input invalide',str_contains($html,'Bungalow inconnu'));
    test('Bonus B activé sur la base applicative',(int)$db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='trigger' AND name='reservation_anti_chevauchement'")->fetchColumn()===1);
} catch (Throwable $e) {
    test('Exécution HTTP : '.$e->getMessage(),false);
    echo file_get_contents($journal);
} finally {
    if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); }
    $db=null;
    if ($ancien===false) { putenv('BUNGALOWS_DB_PATH'); } else { putenv('BUNGALOWS_DB_PATH='.$ancien); }
    @unlink($fichier); @unlink($journal);
}
echo "Résultat HTTP niveau 3 : $ok/$total tests réussis.\n";
exit($ok===$total && $total===12?0:1);
