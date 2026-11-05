<?php

namespace Database\Seeders;

use App\Models\Diagnostico;
use Illuminate\Database\Seeder;

class DiagnosticoSeeder extends Seeder
{
    public function run(): void
    {
        $diagnosticos = [
            // Respiratorio
            ['cie10' => 'J00', 'cie11' => 'CA00', 'nombre' => 'Resfriado común (rinofaringitis aguda)', 'grupo' => 'Respiratorio', 'palabras_clave' => 'resfrío, resfriado, catarro, congestión nasal, nariz tapada, rinorrea, moqueo, mocos, estornudos'],
            ['cie10' => 'J02.9', 'cie11' => 'CA02', 'nombre' => 'Faringitis aguda', 'grupo' => 'Respiratorio', 'palabras_clave' => 'dolor de garganta, garganta irritada, garganta roja, faringitis, odinofagia, molestia al tragar, dolor al tragar'],
            ['cie10' => 'J03.9', 'cie11' => 'CA03', 'nombre' => 'Amigdalitis aguda', 'grupo' => 'Respiratorio', 'palabras_clave' => 'amígdalas, amigdalitis, amígdalas inflamadas, placas en las amígdalas, exudado amigdalino'],
            ['cie10' => 'J01.9', 'cie11' => 'CA01', 'nombre' => 'Sinusitis aguda', 'grupo' => 'Respiratorio', 'palabras_clave' => 'sinusitis, dolor facial, senos paranasales, presión facial, secreción nasal purulenta, dolor de senos'],
            ['cie10' => 'J06.9', 'cie11' => 'CA07', 'nombre' => 'Infección aguda de vías respiratorias superiores', 'grupo' => 'Respiratorio', 'palabras_clave' => 'infección respiratoria, vías respiratorias, tos y resfrío, rinofaringitis, ira'],
            ['cie10' => 'J20.9', 'cie11' => 'CA42', 'nombre' => 'Bronquitis aguda', 'grupo' => 'Respiratorio', 'palabras_clave' => 'bronquitis, tos con flema, tos productiva, flemas, expectoración, roncus, estertores bronquiales'],
            ['cie10' => 'J18.9', 'cie11' => 'CA40.Z', 'nombre' => 'Neumonía', 'grupo' => 'Respiratorio', 'palabras_clave' => 'neumonía, dificultad respiratoria, crepitantes, estertores crepitantes, taquipnea, tiraje, consolidación, dolor al respirar'],
            ['cie10' => 'J45.9', 'cie11' => 'CA23', 'nombre' => 'Asma', 'grupo' => 'Respiratorio', 'palabras_clave' => 'asma, sibilancias, falta de aire, disnea, opresión en el pecho, broncoespasmo, silbido en el pecho'],
            ['cie10' => 'J44.9', 'cie11' => 'CA22', 'nombre' => 'Enfermedad pulmonar obstructiva crónica (EPOC)', 'grupo' => 'Respiratorio', 'palabras_clave' => 'epoc, enfisema, fumador, tos crónica, disnea crónica, tabaquismo crónico'],
            ['cie10' => 'J30.4', 'cie11' => 'CA08.0', 'nombre' => 'Rinitis alérgica', 'grupo' => 'Respiratorio', 'palabras_clave' => 'rinitis, alergia, alérgica, picazón nasal, prurito nasal, rinorrea acuosa, estornudos'],
            ['cie10' => 'J11.1', 'cie11' => '1E32', 'nombre' => 'Influenza (gripe)', 'grupo' => 'Respiratorio', 'palabras_clave' => 'influenza, gripe, gripa, escalofríos, malestar general y fiebre, dolores musculares y fiebre'],
            ['cie10' => 'U07.1', 'cie11' => 'RA01.0', 'nombre' => 'COVID-19', 'grupo' => 'Respiratorio', 'palabras_clave' => 'covid, coronavirus, pérdida del olfato, pérdida del gusto, anosmia, ageusia, contacto covid'],
            
            // Digestivo
            ['cie10' => 'A09', 'cie11' => '1A40', 'nombre' => 'Diarrea y gastroenteritis de presunto origen infeccioso', 'grupo' => 'Digestivo', 'palabras_clave' => 'diarrea, diarreico, deposiciones líquidas, evacuaciones líquidas, heces líquidas, gastroenteritis, vómitos y diarrea, deshidratación'],
            ['cie10' => 'K29.7', 'cie11' => 'DA42', 'nombre' => 'Gastritis', 'grupo' => 'Digestivo', 'palabras_clave' => 'gastritis, ardor de estómago, acidez, dolor epigástrico, epigastralgia, dolor de estómago, quemazón'],
            ['cie10' => 'K21.9', 'cie11' => 'DA22', 'nombre' => 'Enfermedad por reflujo gastroesofágico', 'grupo' => 'Digestivo', 'palabras_clave' => 'reflujo, pirosis, regurgitación, agruras, acidez frecuente, ardor retroesternal'],
            ['cie10' => 'K30', 'cie11' => 'DD90', 'nombre' => 'Dispepsia', 'grupo' => 'Digestivo', 'palabras_clave' => 'dispepsia, indigestión, pesadez, plenitud postprandial, llenura, digestión pesada, empacho'],
            ['cie10' => 'K59.0', 'cie11' => 'ME05', 'nombre' => 'Estreñimiento', 'grupo' => 'Digestivo', 'palabras_clave' => 'estreñimiento, constipación, no evacúa, heces duras, dificultad para evacuar'],
            ['cie10' => 'R10.4', 'cie11' => 'ME04', 'nombre' => 'Dolor abdominal', 'grupo' => 'Digestivo', 'palabras_clave' => 'dolor abdominal, dolor de barriga, dolor de vientre, dolor de panza, dolor en el abdomen, cólicos'],
            ['cie10' => 'B82.9', 'cie11' => null, 'nombre' => 'Parasitosis intestinal', 'grupo' => 'Digestivo', 'palabras_clave' => 'parásitos, parasitosis, lombrices, oxiuros, giardia, ameba, amebiasis, picazón anal, antiparasitario'],

            // Urinario y genital
            ['cie10' => 'N39.0', 'cie11' => 'GC08', 'nombre' => 'Infección de vías urinarias', 'grupo' => 'Urinario y genital', 'palabras_clave' => 'infección urinaria, infección de orina, ardor al orinar, disuria, polaquiuria, orina turbia, urgencia urinaria, dolor al orinar, ardor miccional'],
            ['cie10' => 'N30.0', 'cie11' => 'GC00', 'nombre' => 'Cistitis aguda', 'grupo' => 'Urinario y genital', 'palabras_clave' => 'cistitis, dolor suprapúbico, hematuria, dolor en el bajo vientre al orinar'],
            ['cie10' => 'N76.0', 'cie11' => null, 'nombre' => 'Vaginitis aguda', 'grupo' => 'Urinario y genital', 'palabras_clave' => 'flujo vaginal, vaginitis, secreción vaginal, picazón vaginal, prurito vulvar, mal olor vaginal, leucorrea'],
            ['cie10' => 'B37.3', 'cie11' => '1F23', 'nombre' => 'Candidiasis vulvovaginal', 'grupo' => 'Urinario y genital', 'palabras_clave' => 'candidiasis, hongos vaginales, flujo blanquecino, flujo grumoso, cándida, monilia'],
            ['cie10' => 'Z34.9', 'cie11' => null, 'nombre' => 'Control prenatal (embarazo normal)', 'grupo' => 'Urinario y genital', 'palabras_clave' => 'control prenatal, embarazo, embarazada, gestante, gestación, semanas de gestación, altura uterina, movimientos fetales'],

            // Crónicas y metabólicas
            ['cie10' => 'I10', 'cie11' => 'BA00', 'nombre' => 'Hipertensión arterial esencial', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'hipertensión, presión alta, hta, presión elevada, tensión alta'],
            ['cie10' => 'E11.9', 'cie11' => '5A11', 'nombre' => 'Diabetes mellitus tipo 2', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'diabetes, glucosa alta, glicemia elevada, hiperglucemia, azúcar alta, sed excesiva, poliuria, polidipsia, metformina, dm2'],
            ['cie10' => 'E66.9', 'cie11' => '5B81', 'nombre' => 'Obesidad', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'obesidad, sobrepeso, imc elevado, aumento de peso, obeso'],
            ['cie10' => 'E78.5', 'cie11' => '5C80', 'nombre' => 'Dislipidemia', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'colesterol, triglicéridos, dislipidemia, hipercolesterolemia, colesterol alto, lípidos elevados'],
            ['cie10' => 'D50.9', 'cie11' => '3A00', 'nombre' => 'Anemia por deficiencia de hierro', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'anemia ferropénica, deficiencia de hierro, falta de hierro, hierro bajo, ferritina baja, sulfato ferroso'],
            ['cie10' => 'D64.9', 'cie11' => '3A9Z', 'nombre' => 'Anemia, no especificada', 'grupo' => 'Crónicas y metabólicas', 'palabras_clave' => 'anemia, hemoglobina baja, hemoglobina, palidez, palidez de mucosas'],

            // Piel
            ['cie10' => 'B35.9', 'cie11' => '1F28', 'nombre' => 'Tiña (dermatofitosis)', 'grupo' => 'Piel', 'palabras_clave' => 'tiña, dermatofitosis, lesión circular, lesión anular, placas descamativas, hongos en la piel, micosis cutánea'],
            ['cie10' => 'B86', 'cie11' => '1G04', 'nombre' => 'Escabiosis (sarna)', 'grupo' => 'Piel', 'palabras_clave' => 'sarna, escabiosis, picazón nocturna, prurito nocturno, surcos, lesiones entre los dedos, prurito intenso'],
            ['cie10' => 'B85.0', 'cie11' => '1G00', 'nombre' => 'Pediculosis (piojos)', 'grupo' => 'Piel', 'palabras_clave' => 'piojos, pediculosis, liendres, picazón en el cuero cabelludo, prurito de cabeza'],
            ['cie10' => 'L01.0', 'cie11' => '1B72', 'nombre' => 'Impétigo', 'grupo' => 'Piel', 'palabras_clave' => 'impétigo, costras melicéricas, costras amarillentas, ampollas con costra, pústulas'],
            ['cie10' => 'L03.9', 'cie11' => '1B70', 'nombre' => 'Celulitis', 'grupo' => 'Piel', 'palabras_clave' => 'celulitis, absceso, eritema y calor, piel enrojecida y caliente, piel roja caliente y dolorosa'],
            ['cie10' => 'L20.9', 'cie11' => 'EA80', 'nombre' => 'Dermatitis atópica', 'grupo' => 'Piel', 'palabras_clave' => 'dermatitis atópica, eccema, eczema, atopia, piel seca y picazón, xerosis'],
            ['cie10' => 'L23.9', 'cie11' => 'EK00', 'nombre' => 'Dermatitis alérgica de contacto', 'grupo' => 'Piel', 'palabras_clave' => 'dermatitis de contacto, alergia por contacto, reacción al contacto, erupción por jabón, reacción a cosmético'],
            ['cie10' => 'L50.9', 'cie11' => 'EB00', 'nombre' => 'Urticaria', 'grupo' => 'Piel', 'palabras_clave' => 'urticaria, ronchas, habones, ronchas que pican, erupción pruriginosa'],
            ['cie10' => 'L70.9', 'cie11' => 'ED80', 'nombre' => 'Acné', 'grupo' => 'Piel', 'palabras_clave' => 'acné, espinillas, granos, comedones, barros, pústulas faciales'],

            // Ojos, oídos y boca
            ['cie10' => 'H10.9', 'cie11' => '9A60', 'nombre' => 'Conjuntivitis', 'grupo' => 'Ojos, oídos y boca', 'palabras_clave' => 'conjuntivitis, ojo rojo, ojos rojos, lagañas, secreción ocular, ardor ocular, picazón en los ojos, ojo pegado'],
            ['cie10' => 'H66.9', 'cie11' => 'AB00', 'nombre' => 'Otitis media aguda', 'grupo' => 'Ojos, oídos y boca', 'palabras_clave' => 'otitis, dolor de oído, otalgia, secreción por el oído, otorrea, supuración de oído, oído tapado, tímpano'],
            ['cie10' => 'K02.9', 'cie11' => 'DA08.0', 'nombre' => 'Caries dental', 'grupo' => 'Ojos, oídos y boca', 'palabras_clave' => 'caries, carie, dolor de muela, muela, pieza dental, dolor dental, odontalgia, cavidad dental'],

            // Síntomas y dolor
            ['cie10' => 'G44.2', 'cie11' => '8A81', 'nombre' => 'Cefalea tensional', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'dolor de cabeza, cefalea, cefalea tensional, cefalea opresiva, tensión en el cuello, estrés'],
            ['cie10' => 'G43.9', 'cie11' => '8A80', 'nombre' => 'Migraña', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'migraña, jaqueca, cefalea pulsátil, dolor de cabeza pulsátil, fotofobia, fonofobia, aura, hemicránea'],
            ['cie10' => 'R50.9', 'cie11' => 'MG26', 'nombre' => 'Fiebre', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'fiebre, febril, calentura, temperatura elevada, hipertermia, alza térmica'],
            ['cie10' => 'R05', 'cie11' => 'MD12', 'nombre' => 'Tos', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'tos, tos seca, tose, tos persistente, tos irritativa'],
            ['cie10' => 'R11', 'cie11' => 'MD90', 'nombre' => 'Náuseas y vómitos', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'náuseas, vómitos, vómito, emesis, ganas de vomitar, vomita'],
            ['cie10' => 'R42', 'cie11' => 'MB48.0', 'nombre' => 'Mareo', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'mareo, mareos, mareado, vértigo, inestabilidad, vahído, sensación de desmayo'],
            ['cie10' => 'M54.5', 'cie11' => 'ME84.2', 'nombre' => 'Lumbalgia (dolor lumbar)', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'lumbalgia, dolor lumbar, dolor de espalda, dolor de cintura, dolor en la espalda baja, lumbago, dolor de columna'],
            ['cie10' => 'M79.1', 'cie11' => 'FB32.2', 'nombre' => 'Mialgia (dolor muscular)', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'mialgia, dolor muscular, dolores musculares, dolor en los músculos, contractura, dolor de cuerpo, cuerpo cortado'],
            ['cie10' => 'M25.5', 'cie11' => 'ME82', 'nombre' => 'Artralgia (dolor articular)', 'grupo' => 'Síntomas y dolor', 'palabras_clave' => 'artralgia, dolor articular, dolor de articulaciones, dolor en las articulaciones, dolor de rodilla, dolor en las rodillas, dolor de hombro, dolor de codo, dolor de tobillo'],

            // Infecciosas
            ['cie10' => 'A90', 'cie11' => '1D20', 'nombre' => 'Dengue', 'grupo' => 'Infecciosas', 'palabras_clave' => 'dengue, dolor retroocular, dolor detrás de los ojos, exantema, petequias, plaquetas bajas, mosquito'],
            ['cie10' => 'B54', 'cie11' => '1F4Z', 'nombre' => 'Malaria (paludismo)', 'grupo' => 'Infecciosas', 'palabras_clave' => 'malaria, paludismo, fiebre intermitente, escalofríos y sudoración, anopheles, zona malárica, gota gruesa'],
            ['cie10' => 'B57', 'cie11' => '1F53', 'nombre' => 'Enfermedad de Chagas', 'grupo' => 'Infecciosas', 'palabras_clave' => 'chagas, vinchuca, chagoma, signo de romaña, megacolon, cardiopatía chagásica, chagásico'],
            ['cie10' => 'B01.9', 'cie11' => '1E90', 'nombre' => 'Varicela', 'grupo' => 'Infecciosas', 'palabras_clave' => 'varicela, vesículas, lesiones vesiculares, erupción vesicular, ampollas en todo el cuerpo, lesiones en distintos estadios'],
            ['cie10' => 'B02.9', 'cie11' => '1E91', 'nombre' => 'Herpes zóster', 'grupo' => 'Infecciosas', 'palabras_clave' => 'herpes zóster, zóster, culebrilla, vesículas dolorosas, lesiones en banda, herpes'],

            // Salud mental
            ['cie10' => 'F41.1', 'cie11' => '6B00', 'nombre' => 'Trastorno de ansiedad generalizada', 'grupo' => 'Salud mental', 'palabras_clave' => 'ansiedad, nerviosismo, preocupación excesiva, angustia, crisis de angustia, nervios, inquietud'],
            ['cie10' => 'F32.9', 'cie11' => '6A70', 'nombre' => 'Episodio depresivo', 'grupo' => 'Salud mental', 'palabras_clave' => 'depresión, tristeza, ánimo bajo, desánimo, anhedonia, llanto fácil, pérdida de interés, sin ganas de nada'],

            // Controles
            ['cie10' => 'Z00.0', 'cie11' => 'QA00.0', 'nombre' => 'Examen médico general (control)', 'grupo' => 'Controles', 'palabras_clave' => 'control general, chequeo, chequeo general, examen general, control de rutina, control sano, certificado médico, control médico'],
        ];

        foreach ($diagnosticos as $d) {
            Diagnostico::updateOrCreate(
                ['cie10' => $d['cie10']],
                $d
            );
        }
    }
}