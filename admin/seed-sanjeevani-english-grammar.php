<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Seed Sanjeevani English Grammar Test';
$message = '';
$messageType = 'info';
$testId = 0;

$questions = [
['Choose the correct sentence.',['She goes to school every day.','She go to school every day.','She going to school every day.','She gone to school every day.'],0,'With the third-person singular subject “she”, the simple present verb takes -s: “goes”.','easy'],
['Fill in the blank: I have lived here ___ 2018.',['for','since','from','by'],1,'“Since” is used with a specific starting point in time, such as 2018.','easy'],
['Identify the correct article: He is ___ honest man.',['a','an','the','no article'],1,'“Honest” begins with a vowel sound because the h is silent, so “an” is correct.','easy'],
['Choose the correct past tense: They ___ the match yesterday.',['win','won','have won','winning'],1,'“Yesterday” requires the simple past tense; the past form of “win” is “won”.','easy'],
['Choose the correct preposition: The book is ___ the table.',['in','on','at','by'],1,'“On” is used when something rests on a surface.','easy'],
['Choose the correct plural form of “child”.',['childs','children','childrens','childes'],1,'“Child” has the irregular plural form “children”.','easy'],
['Fill in the blank: Neither Ram nor his friends ___ present.',['was','were','is','has'],1,'With “neither...nor”, the verb agrees with the nearer subject “friends”, so “were” is correct.','medium'],
['Choose the correct comparative form: This road is ___ than that one.',['narrow','narrower','more narrowest','most narrow'],1,'For a short adjective such as “narrow”, the comparative form is “narrower”.','easy'],
['Identify the adverb in the sentence: She sang beautifully.',['She','sang','beautifully','song'],2,'“Beautifully” describes how she sang, so it is an adverb.','easy'],
['Choose the correct passive voice: The police arrested the thief.',['The thief was arrested by the police.','The thief is arrested by the police.','The police was arrested by the thief.','The thief had arrest by the police.'],0,'Simple past active voice changes to “was/were + past participle” in passive voice.','medium'],
['Fill in the blank: If I ___ rich, I would help the poor.',['am','was','were','will be'],2,'In an unreal present condition, “were” is used with all subjects in formal English.','medium'],
['Choose the correct pronoun: This gift is for Riya and ___.',['I','me','my','mine'],1,'After the preposition “for”, the object pronoun “me” is required.','easy'],
['Choose the correctly punctuated sentence.',['What a beautiful day!','What a beautiful day.','What, a beautiful day?','What a beautiful, day!'],0,'An exclamatory sentence ends with an exclamation mark.','easy'],
['Select the correct form: He ___ already finished his work.',['has','have','had been','is'],0,'With the singular subject “he”, the present perfect uses “has + past participle”.','easy'],
['Choose the correct conjunction: I stayed at home ___ it was raining.',['but','because','although','or'],1,'“Because” introduces the reason for staying at home.','easy'],
['Identify the abstract noun.',['table','honesty','teacher','river'],1,'“Honesty” names a quality or idea that cannot be physically touched.','easy'],
['Choose the correct reported speech: He said, “I am tired.”',['He said that he was tired.','He said that I am tired.','He says that he was tired.','He told that he is tired.'],0,'In reported speech after a past reporting verb, “am” normally changes to “was” and “I” changes according to the speaker.','medium'],
['Fill in the blank: She is good ___ mathematics.',['in','at','on','for'],1,'The standard collocation is “good at” a subject or activity.','easy'],
['Choose the correct question tag: You are coming, ___?',['are you','aren’t you','do you','won’t you'],1,'A positive statement takes a negative tag using the same auxiliary: “aren’t you?”','medium'],
['Select the correct sentence.',['There are many informations here.','There is much information here.','There are much information here.','There is many information here.'],1,'“Information” is uncountable, so it takes “much” and a singular verb.','medium'],
['Choose the correct modal: You ___ wear a helmet while riding a motorcycle.',['might','must','could','would'],1,'“Must” expresses a strong obligation or rule.','easy'],
['Fill in the blank: By next month, she ___ the course.',['completes','completed','will have completed','has completed'],2,'An action completed before a future time uses the future perfect: “will have completed”.','medium'],
['Identify the adjective in the sentence: The tall boy won the race.',['boy','won','tall','race'],2,'“Tall” describes the noun “boy”, so it is an adjective.','easy'],
['Choose the correct infinitive: I want ___ a doctor.',['become','to become','becoming','became'],1,'The verb “want” is followed by the infinitive “to + verb”.','easy'],
['Select the correct spelling.',['accomodation','accommodation','acommodation','accommadation'],1,'The correct spelling is “accommodation”, with double c and double m.','medium'],
['Choose the correct form: One of the students ___ absent.',['are','were','is','have'],2,'The subject is “one”, which is singular, so the verb is “is”.','medium'],
['Fill in the blank: Hardly had I reached the station ___ the train left.',['than','when','then','while'],1,'The standard pair is “hardly...when”.','hard'],
['Choose the correct determiner: There are ___ apples in the basket.',['a little','much','a few','little'],2,'“Apples” is a plural countable noun, so “a few” is correct.','easy'],
['Select the correct sentence.',['He is senior than me.','He is senior to me.','He is more senior to me.','He is senior from me.'],1,'The adjective “senior” is followed by “to”, not “than”.','medium'],
['Choose the correct gerund: ___ is good exercise.',['Swim','Swimming','To swam','Swum'],1,'A gerund can function as the subject of a sentence; “Swimming” is the gerund form.','easy'],
['Identify the type of sentence: Please close the door.',['Declarative','Interrogative','Imperative','Exclamatory'],2,'The sentence gives a request or command, so it is imperative.','easy'],
['Choose the correct tense: When I arrived, they ___ dinner.',['have','had','were having','are having'],2,'An action in progress when another past action occurred uses the past continuous.','medium'],
['Fill in the blank: No sooner did the bell ring ___ the students rushed out.',['when','than','then','as'],1,'The standard pair is “no sooner...than”.','hard'],
['Choose the correct relative pronoun: The man ___ helped me was kind.',['which','whose','whom','who'],3,'“Who” is used as the subject relative pronoun for a person.','easy'],
['Select the correct indirect question.',['Can you tell me where is the bank?','Can you tell me where the bank is?','Can you tell me where does the bank is?','Can you tell me where bank is the?'],1,'Indirect questions use statement word order: subject before verb.','medium'],
['Choose the correct word: The medicine had no ___ on the patient.',['affect','effect','affection','effective'],1,'“Effect” is a noun meaning result; “affect” is usually a verb.','medium'],
['Fill in the blank: She prefers tea ___ coffee.',['than','to','over than','from'],1,'The standard structure is “prefer A to B”.','easy'],
['Choose the correct transformation: He is too weak to walk.',['He is so weak that he cannot walk.','He is very weak but he can walk.','He is weak enough to walk.','He is not weak to walk.'],0,'“Too...to” can be changed to “so...that...cannot” without changing the meaning.','medium'],
['Identify the subject in: The old house needs repair.',['old','house','The old house','repair'],2,'The complete subject is “The old house”.','easy'],
['Choose the correct verb: Each of the players ___ a medal.',['have','has','are having','were'],1,'“Each” is singular and takes the singular verb “has”.','medium'],
['Fill in the blank: I look forward to ___ you soon.',['see','seeing','saw','have seen'],1,'In “look forward to”, “to” is a preposition and is followed by a gerund.','medium'],
['Choose the correct sentence.',['The sceneries are beautiful.','The scenery is beautiful.','The scenery are beautiful.','The sceneries is beautiful.'],1,'“Scenery” is an uncountable noun and takes a singular verb.','medium'],
['Select the antonym of “ancient”.',['old','modern','historic','traditional'],1,'“Modern” is the opposite of “ancient”.','easy'],
['Select the synonym of “rapid”.',['slow','quick','weak','quiet'],1,'“Rapid” means fast or quick.','easy'],
['Choose the correct phrasal verb: Please ___ the lights before leaving.',['put on','turn off','look after','give up'],1,'“Turn off” means stop a light or electrical device from operating.','easy'],
['Fill in the blank: He has been working here ___ five years.',['since','for','from','at'],1,'“For” is used with a duration such as five years.','easy'],
['Choose the correctly formed conditional: If it rains, we ___ at home.',['stayed','will stay','would stay','had stayed'],1,'The first conditional uses present simple in the if-clause and “will + verb” in the main clause.','medium'],
['Choose the correct possessive form.',['the boys bag','the boy bag','the boy’s bag','the boys’s bag'],2,'For one boy, add apostrophe + s: “the boy’s bag”.','easy'],
['Identify the figure of speech: “The wind whispered through the trees.”',['Simile','Metaphor','Personification','Hyperbole'],2,'Giving the wind the human ability to whisper is personification.','medium'],
['Choose the correct sentence using “unless”.',['Unless you work hard, you will not succeed.','Unless you do not work hard, you will not succeed.','Unless you worked hard, you will succeed.','Unless you will work hard, you succeed.'],0,'“Unless” means “if not”; it should not normally be followed by another negative in this structure.','medium']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['seed_test'])) {
    try {
        $conn->begin_transaction();
        $name = 'Sanjeevani Institute Lucknow';
        $stmt = $conn->prepare('SELECT id,name FROM mock_test_institutes WHERE LOWER(TRIM(name))=LOWER(?) LIMIT 1');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $institute = $stmt->get_result()->fetch_assoc();
        if (!$institute) throw new RuntimeException('Institute not found. Please confirm the exact name: Sanjeevani Institute Lucknow');
        $instituteId = (int)$institute['id'];

        $slug = 'sanjeevani-english-grammar-practice-test-50';
        $title = 'English Grammar Practice Test – 50 Questions';
        $examName = 'English Grammar';
        $accessCode = 'SANJEEVANI-ENG50';
        $hash = password_hash($accessCode, PASSWORD_DEFAULT);
        $description = 'A 50-question English grammar practice test covering tenses, articles, prepositions, voice, narration, vocabulary and sentence correction.';
        $instructions = 'Answer all questions carefully. Each correct answer carries 1 mark. There is no negative marking. Explanations are available after submission.';

        $find = $conn->prepare('SELECT id FROM mock_tests WHERE institute_id=? AND slug=? LIMIT 1');
        $find->bind_param('is', $instituteId, $slug);
        $find->execute();
        $existing = $find->get_result()->fetch_assoc();

        if ($existing) {
            $testId = (int)$existing['id'];
            $update = $conn->prepare("UPDATE mock_tests SET title=?,exam_name=?,description=?,instructions=?,duration_minutes=50,marks_per_correct=1,negative_marks=0,passing_percentage=40,language='English',randomize_questions=1,randomize_options=1,show_answers=1,publication_status='published',visibility='private',access_code=?,access_code_hash=?,registration_required=1,restrict_to_enrolled_students=0,maximum_attempts=5,result_release_mode='immediate',allow_marksheet_download=1,show_rank=1 WHERE id=?");
            $update->bind_param('ssssssi', $title, $examName, $description, $instructions, $accessCode, $hash, $testId);
            $update->execute();
            $conn->query('DELETE FROM mock_test_questions WHERE test_id=' . $testId);
        } else {
            $insert = $conn->prepare("INSERT INTO mock_tests(institute_id,title,slug,exam_name,description,instructions,duration_minutes,marks_per_correct,negative_marks,passing_percentage,language,randomize_questions,randomize_options,show_answers,publication_status,visibility,access_code,access_code_hash,registration_required,restrict_to_enrolled_students,maximum_attempts,result_release_mode,allow_marksheet_download,show_rank) VALUES(?,?,?,?,?,?,50,1,0,40,'English',1,1,1,'published','private',?,?,1,0,5,'immediate',1,1)");
            $insert->bind_param('isssssss', $instituteId, $title, $slug, $examName, $description, $instructions, $accessCode, $hash);
            $insert->execute();
            $testId = (int)$conn->insert_id;
        }

        $qStmt = $conn->prepare('INSERT INTO mock_test_questions(test_id,question_text,explanation,difficulty,sort_order) VALUES(?,?,?,?,?)');
        $oStmt = $conn->prepare('INSERT INTO mock_test_options(question_id,option_text,is_correct,sort_order) VALUES(?,?,?,?)');
        foreach ($questions as $index => $item) {
            [$questionText,$options,$correct,$explanation,$difficulty] = $item;
            $sortOrder = $index + 1;
            $qStmt->bind_param('isssi', $testId, $questionText, $explanation, $difficulty, $sortOrder);
            $qStmt->execute();
            $questionId = (int)$conn->insert_id;
            foreach ($options as $optionIndex => $optionText) {
                $isCorrect = $optionIndex === $correct ? 1 : 0;
                $optionSort = $optionIndex + 1;
                $oStmt->bind_param('isii', $questionId, $optionText, $isCorrect, $optionSort);
                $oStmt->execute();
            }
        }
        $conn->commit();
        $message = 'Success: 50 English grammar questions were added and the test was published.';
        $messageType = 'success';
    } catch (Throwable $e) {
        @$conn->rollback();
        $message = 'Could not create the test: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="container-fluid">
  <div class="card shadow-sm" style="max-width:900px">
    <div class="card-header bg-primary text-white"><h2 class="h5 mb-0">Sanjeevani English Grammar Test Seeder</h2></div>
    <div class="card-body">
      <?php if ($message !== ''): ?><div class="alert alert-<?=htmlspecialchars($messageType)?>"><?=htmlspecialchars($message)?></div><?php endif; ?>
      <p>This tool creates or refreshes a published private test for <strong>Sanjeevani Institute Lucknow</strong>.</p>
      <ul>
        <li>50 English grammar multiple-choice questions</li>
        <li>Correct answer and English explanation for every question</li>
        <li>Duration: 50 minutes</li>
        <li>Passing marks: 40%</li>
        <li>Access code: <strong>SANJEEVANI-ENG50</strong></li>
      </ul>
      <form method="post" onsubmit="return confirm('Create or refresh this 50-question test?')">
        <input type="hidden" name="seed_test" value="1">
        <button class="btn btn-success btn-lg"><i class="bi bi-database-add me-1"></i> Create / Refresh Test</button>
        <a class="btn btn-outline-secondary btn-lg" href="institution-mock-tests.php">Back</a>
      </form>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
