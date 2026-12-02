(function () {
    'use strict';

    const API_URL = window.MEDREC_API_URL || '/api/pediatrician/medical-records';
    let currentEncounterData = null;
    let currentGrowthMetricDisp = 'weight';
    let currentGrowthMetricForm = 'weight';
    let dispGrowthChartInstance = null;
    let formGrowthChartInstance = null;
    let activePatientData = null;
    let recordLoadSequence = 0;
    let wellnessSaving = false;
    let isExportingRecord = false;

    function esc(text) {
        const d = document.createElement('div');
        d.textContent = String(text ?? '');
        return d.innerHTML;
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return String(value);
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    function formatTime(value) {
        if (!value) return '—';
        const match = String(value).match(/^(\d{2}):(\d{2})/);
        if (!match) return String(value);
        let hours = Number(match[1]);
        const minutes = match[2];
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;
        return `${hours}:${minutes} ${ampm}`;
    }

    function display(value, fallback = '—') {
        const text = String(value ?? '').trim();
        return text === '' ? fallback : text;
    }

    function fullName(parts) {
        return parts.filter(Boolean).map((p) => String(p).trim()).join(' ').trim();
    }

    function computeChildAgeInMonths(birthDateStr) {
        if (!birthDateStr) return null;
        const b = new Date(birthDateStr);
        if (Number.isNaN(b.getTime())) return null;
        const now = new Date();
        let months = (now.getFullYear() - b.getFullYear()) * 12 + (now.getMonth() - b.getMonth());
        const dayDiff = now.getDate() - b.getDate();
        if (dayDiff < 0) {
            months -= 1;
            const prevMonthDays = new Date(now.getFullYear(), now.getMonth(), 0).getDate();
            months += (prevMonthDays + dayDiff) / prevMonthDays;
        } else {
            const currentMonthDays = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
            months += dayDiff / currentMonthDays;
        }
        return Math.max(0, parseFloat(months.toFixed(1)));
    }

    function formatAgeText(months) {
        if (months === null || !Number.isFinite(months)) return '—';
        if (months < 1) {
            const days = Math.round(months * 30.4375);
            return `${days} day${days === 1 ? '' : 's'}`;
        }
        if (months < 24) {
            return `${Math.floor(months)} mo${Math.floor(months) === 1 ? '' : 's'}`;
        }
        const y = Math.floor(months / 12);
        const m = Math.floor(months % 12);
        return m > 0 ? `${y}y ${m}mo` : `${y} year${y === 1 ? '' : 's'}`;
    }

    const PEDIATRIC_MILESTONE_DATASETS = {
        '2m': {
            label: '2 Months',
            minMonths: 0,
            maxMonths: 3,
            domains: {
                gross: [
                    'Lifts head and chest 45° to 90° with sturdy forearm prop (Advanced)',
                    'Rolls partly from side to back or sustains head vertical when upright (Advanced)',
                    'Bears slight weight on legs when held upright (Early Emerging)',
                    'Turns head toward sounds/light smoothly from side to side (Early Emerging)',
                    'Holds head up 45 degrees steadily when prone on tummy (Expected Average)',
                    'Moves both arms and both legs equally with smooth reciprocal kicks (Average Benchmark)',
                    'Opens hands briefly from tight neonatal fists (Baseline Skill)',
                    'Briefly lifts chin off mattress when placed on tummy (Red-Flag Deficit)',
                    'Maintains symmetrical limb posture without persistent hyperextension (Red-Flag Deficit)'
                ],
                fine: [
                    'Swipes accurately at dangling toys overhead with targeted reaching (Advanced)',
                    'Clasps both hands together across midline intentionally (Advanced)',
                    'Retains and shakes small rattle placed in hand for >10 seconds (Early Emerging)',
                    'Follows moving object or human face smoothly through full 180° arc (Early Emerging)',
                    'Tracks moving object or face past midline (90° to 120°) (Expected Average)',
                    'Brings hands to mouth or face spontaneously (Average Benchmark)',
                    'Holds rattle briefly when placed into palm before dropping (Baseline Skill)',
                    'Opens hands intermittently rather than maintaining tight continuous fists (Red-Flag Deficit)',
                    'Demonstrates bilateral active grasp reflex without asymmetry (Red-Flag Deficit)'
                ],
                lang: [
                    'Vocalizes prolonged vowel chains ("ah-goo", "eh-heh") in social dialogue (Advanced)',
                    'Laughs, chuckles, or squeals when playful sounds are made (Advanced)',
                    'Responds to mother\'s voice with distinct happy pitch modulation (Early Emerging)',
                    'Smiles and coos reciprocally when spoken to by caregiver (Early Emerging)',
                    'Makes distinct vocal sounds other than crying (cooing, gurgling "ooh", "aah") (Expected Average)',
                    'Quiets down or alerts when caregiver speaks nearby (Average Benchmark)',
                    'Turns eyes or head toward sound of caregiver\'s voice (Baseline Skill)',
                    'Startles, blinks, or widens eyes in response to sudden loud noises (Red-Flag Deficit)',
                    'Produces variable cry intonations to signal hunger, fatigue, or discomfort (Red-Flag Deficit)'
                ],
                social: [
                    'Initiates social engagement with vocalization and bright gaze to caregiver (Advanced)',
                    'Sustains joyful eye contact and mirrors basic caregiver facial expressions (Advanced)',
                    'Excitedly kicks and smiles upon seeing parent approaching crib (Early Emerging)',
                    'Smiles spontaneously at familiar people and faces (social smile) (Early Emerging)',
                    'Locks eyes on caregiver\'s face and smiles in direct response (Expected Average)',
                    'Calms down within 1–2 minutes when spoken to, held, or comforted (Average Benchmark)',
                    'Maintains sustained visual attention on human face within 8–12 inches (Baseline Skill)',
                    'Shows brief comforting response to gentle rocking, swaddling, or touch (Red-Flag Deficit)',
                    'Demonstrates awareness of environment and alerts to visual presence (Red-Flag Deficit)'
                ]
            }
        },
        '4m': {
            label: '4 Months',
            minMonths: 3.1,
            maxMonths: 5,
            domains: {
                gross: [
                    'Rolls fully from tummy to back independently and reliably (Advanced)',
                    'Maintains stable sitting with light hand support at hips (Advanced)',
                    'Pushes chest completely clear of surface with elbows extended (Early Emerging)',
                    'Bears almost full weight on legs when supported upright on flat surface (Early Emerging)',
                    'Pushes up onto forearms/elbows with head held high (90°) when on tummy (Expected Average)',
                    'Holds head steady without head lag or bobbing when held in seated position (Average Benchmark)',
                    'Turns head freely in all directions while supported upright (Baseline Skill)',
                    'Lifts head and shoulders at least 45° during tummy time without distress (Red-Flag Deficit)',
                    'Brings feet together and kicks symmetrically when resting on back (Red-Flag Deficit)'
                ],
                fine: [
                    'Transfers objects tentatively between hands across midline (Advanced)',
                    'Reaches smoothly with one hand to grab a dangling toy (Advanced)',
                    'Holds toy with two hands simultaneously and brings it to mouth (Early Emerging)',
                    'Shakes, bats, and manipulates toys with intentional wrist movement (Early Emerging)',
                    'Reaches for and successfully grasps dangling toy with both hands (Expected Average)',
                    'Brings hands together in midline over chest during play (Average Benchmark)',
                    'Holds small toy placed in palm for >30 seconds without dropping (Baseline Skill)',
                    'Keeps hands mostly open and relaxed rather than fisted (Red-Flag Deficit)',
                    'Looks at and visually tracks hands and objects held in view (Red-Flag Deficit)'
                ],
                lang: [
                    'Produces multisyllabic consonant-vowel combinations ("ba-ba", "da-da") (Advanced)',
                    'Imitates pitch, tone, or rhythm of adult vocalization (Advanced)',
                    'Blows raspberries or produces bubbly vocal trills with lips (Early Emerging)',
                    'Vocalizes loudly to express excitement, pleasure, or displeasure (Early Emerging)',
                    'Chuckles and laughs out loud during play or tickling (Expected Average)',
                    'Makes sounds back ("cooing", "gurgling") when spoken to in conversation (Average Benchmark)',
                    'Turns head and eyes promptly toward direction of speaking voice (Baseline Skill)',
                    'Makes varied vocalizations other than crying when alert and comfortable (Red-Flag Deficit)',
                    'Responds consistently to sudden noises or parent\'s voice across room (Red-Flag Deficit)'
                ],
                social: [
                    'Reaches out arms toward caregiver eagerly to request being picked up (Advanced)',
                    'Anticipates feeding or peek-a-boo with excited body movements (Advanced)',
                    'Shows distinct preference and warmer response to primary caregivers (Early Emerging)',
                    'Laughs, squeals, and smiles spontaneously to initiate interaction (Early Emerging)',
                    'Smiles spontaneously at people and chuckles when someone tries to make laugh (Expected Average)',
                    'Looks at you, moves arms/legs, or makes sounds to keep your attention (Average Benchmark)',
                    'Calms easily when soothed and enjoys social face-to-face play (Baseline Skill)',
                    'Establishes and maintains reciprocal eye contact with caregivers (Red-Flag Deficit)',
                    'Shows distinct affective response (crying, quiet alert) to emotional tone (Red-Flag Deficit)'
                ]
            }
        },
        '6m': {
            label: '6 Months',
            minMonths: 5.1,
            maxMonths: 7.5,
            domains: {
                gross: [
                    'Pivots in circles on tummy and pulls self forward along floor (combat crawl) (Advanced)',
                    'Sits erect without any hand support for >1 minute (Advanced)',
                    'Rolls effortlessly in both directions (tummy to back, back to tummy) (Early Emerging)',
                    'Bounces actively on legs when supported in standing position (Early Emerging)',
                    'Rolls from tummy to back and back to tummy; sits with tripod hand support (Expected Average)',
                    'Pushes up with straight arms lifting upper abdomen off floor during tummy time (Average Benchmark)',
                    'Supports considerable body weight on feet when held upright (Baseline Skill)',
                    'Lifts head and chest steadily without head lag when pulled to sit (Red-Flag Deficit)',
                    'Tolerates tummy time with head lifted without constant flopping or arching (Red-Flag Deficit)'
                ],
                fine: [
                    'Uses radial-palmar grasp to pick up small 1-inch cube or biscuit (Advanced)',
                    'Bangs two toys together held in each hand (Advanced)',
                    'Reaches accurately with one hand while stabilizing body with other (Early Emerging)',
                    'Drops one toy deliberately when offered another interesting toy (Early Emerging)',
                    'Transfers toys and objects smoothly from one hand to the other (Expected Average)',
                    'Reaches for and grabs desired objects within easy reach (Average Benchmark)',
                    'Brings items to mouth to explore texture, shape, and taste (Baseline Skill)',
                    'Grasps objects placed into palm and retains them intentionally (Red-Flag Deficit)',
                    'Extends fingers symmetrically to touch and explore presented surfaces (Red-Flag Deficit)'
                ],
                lang: [
                    'Responds consistently to own name by stopping activity and turning (Advanced)',
                    'Produces distinct repetitive syllables ("ma-ma-ma", "ba-ba-ba") (Advanced)',
                    'Vocalizes different sounds for happiness, hunger, tiredness, and discomfort (Early Emerging)',
                    'Imitates simple sounds like coughs, tongue clicks, or lip bubbles (Early Emerging)',
                    'Babbles with string of consonant-vowel sounds ("ba", "da", "ga", "ma") (Expected Average)',
                    'Takes turns exchanging sounds and pauses in conversation with caregiver (Average Benchmark)',
                    'Blows "raspberries" and makes squealing or high-pitched playful sounds (Baseline Skill)',
                    'Vocalizes when spoken to or when looking in a mirror (Red-Flag Deficit)',
                    'Reacts attentively to voices without needing visual cues (Red-Flag Deficit)'
                ],
                social: [
                    'Initiates interactive games like peek-a-boo or clapping games (Advanced)',
                    'Shows clear stranger anxiety or wariness toward unfamiliar people (Advanced)',
                    'Looks at self in mirror and pats mirror reflection playfully (Early Emerging)',
                    'Smiles and reaches out to other children or siblings (Early Emerging)',
                    'Knows familiar caregivers and clearly distinguishes them from strangers (Expected Average)',
                    'Enjoys playful interaction and laughs happily during games (patty-cake, tickles) (Average Benchmark)',
                    'Shows emotions of joy, excitement, frustration, and sadness (Baseline Skill)',
                    'Reaches out toward primary caregiver for comfort when distressed (Red-Flag Deficit)',
                    'Maintains warm social reciprocity and shared gaze during feeding and play (Red-Flag Deficit)'
                ]
            }
        },
        '9m': {
            label: '9 Months',
            minMonths: 7.5,
            maxMonths: 10.5,
            domains: {
                gross: [
                    'Cruises while holding furniture or stands alone for a couple of seconds (Advanced)',
                    'Creeps on hands and knees smoothly and rapidly across room (Advanced)',
                    'Transitions independently from sitting down to hands-and-knees crawl (Early Emerging)',
                    'Pulls up to a stand at furniture and lowers self down with control (Early Emerging)',
                    'Gets into a seated position without help and sits steadily without hand support (Expected Average)',
                    'Crawls on belly (commando crawl) or scoots across floor to reach objects (Average Benchmark)',
                    'Bears full weight on feet and bounces vigorously when supported standing (Baseline Skill)',
                    'Sits stably without falling backward when lightly bumped or reaching (Red-Flag Deficit)',
                    'Shows symmetrical use and movement of both legs and both arms (Red-Flag Deficit)'
                ],
                fine: [
                    'Pokes and explores small details or holes using isolated index finger (Advanced)',
                    'Picks up tiny crumb or raisin using neat pincer grasp (thumb and index fingertip) (Advanced)',
                    'Bangs two blocks together enthusiastically with bilateral coordination (Early Emerging)',
                    'Releases objects intentionally into adult\'s open hand (Early Emerging)',
                    'Uses early/inferior pincer grasp (thumb and side of index finger) to pick up food (Expected Average)',
                    'Transfers objects easily between hands and passes item from hand to hand (Average Benchmark)',
                    'Reaches with one hand while holding another toy in opposite hand (Baseline Skill)',
                    'Reaches accurately for toys without tremor or persistent unsteadiness (Red-Flag Deficit)',
                    'Opens fingers to drop objects rather than maintaining persistent grasp (Red-Flag Deficit)'
                ],
                lang: [
                    'Understands "no" and simple verbal prohibitions by pausing (Advanced)',
                    'Waves "bye-bye" or shakes head "no" meaningfully upon verbal request (Advanced)',
                    'Imitates distinct speech sounds or rhythm patterns spoken by adult (Early Emerging)',
                    'Says "mama" or "dada" nonspecifically to attract attention (Early Emerging)',
                    'Babbles repetitive syllable chains ("tatata", "mamama", "bababa") (Expected Average)',
                    'Lifts arms up high in clear gestural signal to be picked up (Average Benchmark)',
                    'Responds immediately when own name is called by turning head (Baseline Skill)',
                    'Looks at familiar everyday objects when named (e.g. "where is the ball?") (Red-Flag Deficit)',
                    'Uses vocalizations and gestures to request help or express protest (Red-Flag Deficit)'
                ],
                social: [
                    'Plays interactive give-and-take games (hands ball and expects it back) (Advanced)',
                    'Follows adult point to locate distant toy across room (joint attention) (Advanced)',
                    'Demonstrates marked separation distress when primary caregiver leaves view (Early Emerging)',
                    'Explores environment confidently while visually checking back with parent (Early Emerging)',
                    'Is clingy or cautious around strangers and seeks comfort from familiar adults (Expected Average)',
                    'Plays social games eagerly (peek-a-boo, pat-a-cake, waving) (Average Benchmark)',
                    'Shows varied emotional expressions (delight, fear, surprise, stubbornness) (Baseline Skill)',
                    'Smiles and coos when looking at own reflection in mirror (Red-Flag Deficit)',
                    'Responds to emotional expressions of others (e.g. looks concerned if baby cries) (Red-Flag Deficit)'
                ]
            }
        },
        '12m': {
            label: '12 Months (1 Year)',
            minMonths: 10.5,
            maxMonths: 15,
            domains: {
                gross: [
                    'Walks well independently across room without assistance or stumbling (Advanced)',
                    'Bends down to pick up a toy from floor and stands back up without support (Advanced)',
                    'Takes 4 to 8 independent steps with arms high in "high guard" position (Early Emerging)',
                    'Stands alone unsupported for 5 to 10 seconds (Early Emerging)',
                    'Pulls up to stand at furniture and cruises smoothly along edge (Expected Average)',
                    'Lowers self gently from standing to sitting on floor without falling (Average Benchmark)',
                    'Crawls rapidly on hands and knees up small obstacles or steps (Baseline Skill)',
                    'Sits securely on floor and reaches in all directions without losing balance (Red-Flag Deficit)',
                    'Bears full weight on legs when standing with handheld support (Red-Flag Deficit)'
                ],
                fine: [
                    'Stacks two 1-inch blocks on top of each other successfully (Advanced)',
                    'Turns cardboard book pages one by one with adult (Advanced)',
                    'Points with isolated index finger to indicate items of interest (Early Emerging)',
                    'Taps two blocks together intentionally in rhythmic clapping motion (Early Emerging)',
                    'Uses neat pincer grasp (tips of thumb and index finger) to pick up tiny crumbs (Expected Average)',
                    'Puts small items into a cup/container and takes them back out (Average Benchmark)',
                    'Releases objects deliberately into another person\'s hand upon request (Baseline Skill)',
                    'Holds small toys with both hands and manipulates moving parts (Red-Flag Deficit)',
                    'Reaches and grabs without preference for only one hand (no early handedness) (Red-Flag Deficit)'
                ],
                lang: [
                    'Uses 2 to 3 specific recognizable words correctly in addition to mama/dada (Advanced)',
                    'Follows 1-step verbal command without gestures (e.g. "give it to me") (Advanced)',
                    'Says "mama" or "dada" specifically to the correct parent (Early Emerging)',
                    'Points to picture or object when asked "where is the puppy?" (Early Emerging)',
                    'Says at least 1 specific word with meaning ("mama", "dada", "baba", "milk") (Expected Average)',
                    'Waves "bye-bye" and shakes head vigorously for "no" (Average Benchmark)',
                    'Understands simple words like "no", "up", "bottle", and "bye-bye" (Baseline Skill)',
                    'Responds reliably to name even when absorbed in looking at toys (Red-Flag Deficit)',
                    'Babbles with expressive inflection and cadence that mimics speech (Red-Flag Deficit)'
                ],
                social: [
                    'Brings book or favorite toy to caregiver specifically to share enjoyment (Advanced)',
                    'Initiates pretend play (e.g. pretends to drink from empty toy cup) (Advanced)',
                    'Shows empathy or distress when hearing another child cry (Early Emerging)',
                    'Reaches out and hands toy to adult to ask for play or assistance (Early Emerging)',
                    'Plays interactive games like patty-cake, peek-a-boo, and rolling ball (Expected Average)',
                    'Searches persistently for object hidden under cloth (understands object permanence) (Average Benchmark)',
                    'Shows clear wariness of unfamiliar people and checks parent\'s face in new places (Baseline Skill)',
                    'Responds with joy to social praise, clapping, or cheering from family (Red-Flag Deficit)',
                    'Maintains warm joint attention and eye contact during play (Red-Flag Deficit)'
                ]
            }
        },
        '18m': {
            label: '18 Months (1.5 Years)',
            minMonths: 15.1,
            maxMonths: 21,
            domains: {
                gross: [
                    'Runs with coordination and stops without falling or running into walls (Advanced)',
                    'Kicks a stationary ball forward without losing balance (Advanced)',
                    'Walks up stairs with one hand held or holding handrail (step-to pattern) (Early Emerging)',
                    'Walks backwards 2 or 3 steps smoothly (Early Emerging)',
                    'Walks steadily across rooms without holding onto anyone or anything (Expected Average)',
                    'Climbs onto low adult chairs or sofa and turns around to sit down (Average Benchmark)',
                    'Pulls wheeled pull-toys behind while walking forward (Baseline Skill)',
                    'Walks independently without broad-base ataxia or frequent unprovoked falls (Red-Flag Deficit)',
                    'Can squat to retrieve a dropped item and stand back up (Red-Flag Deficit)'
                ],
                fine: [
                    'Builds a stable tower of 4 to 5 blocks (Advanced)',
                    'Draws vertical crayon line or imitates horizontal stroke after demonstration (Advanced)',
                    'Uses child spoon to feed self applesauce with minimal spilling (Early Emerging)',
                    'Removes socks, hat, and unzips large zippers independently (Early Emerging)',
                    'Stacks at least 3 blocks on top of each other without toppling (Expected Average)',
                    'Scribbles spontaneously and enthusiastically with a crayon on paper (Average Benchmark)',
                    'Drinks from an open cup with both hands with only minor spills (Baseline Skill)',
                    'Uses fine pincer grasp to pick up tiny snacks and insert into narrow openings (Red-Flag Deficit)',
                    'Turns pages of board book 2 or 3 pages at a time (Red-Flag Deficit)'
                ],
                lang: [
                    'Uses 20 or more spoken words and speaks in 2-word spontaneous phrases (Advanced)',
                    'Points to at least 4 named body parts on self or doll (Advanced)',
                    'Says 10 to 15 recognizable words spontaneously (Early Emerging)',
                    'Follows 2-step related verbal command (e.g. "pick up shoe and bring to mommy") (Early Emerging)',
                    'Says at least 3 to 10 single recognizable words consistently (Expected Average)',
                    'Points with index finger to ask for an item or show something interesting (Average Benchmark)',
                    'Follows simple 1-step verbal directions without needing physical gestures (Baseline Skill)',
                    'Shakes head "no" and nods "yes" or combines gestures with vocal sounds (Red-Flag Deficit)',
                    'Responds consistently to simple questions like "where is daddy?" (Red-Flag Deficit)'
                ],
                social: [
                    'Engages in elaborate symbolic pretend play (tucks stuffed teddy into bed) (Advanced)',
                    'Shows awareness of emotional states and comforts caregiver who acts hurt (Advanced)',
                    'Enjoys imitating household chores (sweeping, wiping table, folding) (Early Emerging)',
                    'Plays alongside other toddlers cooperatively and shares giggles (Early Emerging)',
                    'Points to show you something interesting across room to share attention (Expected Average)',
                    'Looks at picture pages in a book together and points when caregiver asks (Average Benchmark)',
                    'Engages in simple pretend play (e.g. feeding doll or teddy bear with toy spoon) (Baseline Skill)',
                    'Walks away from caregiver to explore room but glances back periodically for safety (Red-Flag Deficit)',
                    'Shows spontaneous affection (hugs, kisses) to familiar family members (Red-Flag Deficit)'
                ]
            }
        },
        '24m': {
            label: '24 Months (2 Years)',
            minMonths: 21.1,
            maxMonths: 30,
            domains: {
                gross: [
                    'Alternates feet going up stairs without holding onto rail (Advanced)',
                    'Pedals a small tricycle forward or rides balance bike with control (Advanced)',
                    'Jumps down from bottom stair tread with both feet landing together (Early Emerging)',
                    'Stands momentarily on one foot without tipping over (Early Emerging)',
                    'Kicks a ball forward and runs smoothly without frequent tripping (Expected Average)',
                    'Walks up and down stairs two feet per step holding onto railing or wall (Average Benchmark)',
                    'Throws a small ball overhead forward toward adult (Baseline Skill)',
                    'Runs with steady gait and changes direction without falling (Red-Flag Deficit)',
                    'Climbs onto furniture and playground structures safely (Red-Flag Deficit)'
                ],
                fine: [
                    'Copies a vertical line (|) and circular stroke with crayon (Advanced)',
                    'Strings large wooden beads or threads pasta onto yarn (Advanced)',
                    'Builds a tower of 6 to 7 blocks reliably (Early Emerging)',
                    'Uses child safety scissors or snips paper edges (Early Emerging)',
                    'Builds a tower of 4 or more small blocks (Expected Average)',
                    'Uses a child spoon and fork to feed self without major spilling (Average Benchmark)',
                    'Turns door knobs, unscrews wide lids, and flips light switches (Baseline Skill)',
                    'Turns pages of book one page at a time (Red-Flag Deficit)',
                    'Holds crayon with thumb and fingertips rather than closed fist (Red-Flag Deficit)'
                ],
                lang: [
                    'Speaks in 3- to 4-word sentences and asks "what\'s that?" questions (Advanced)',
                    'Speech is intelligible to family members >75% of the time (Advanced)',
                    'Uses pronouns ("I", "me", "you") and prepositions ("in", "on") correctly (Early Emerging)',
                    'Follows 2-step unrelated verbal instructions (e.g. "close door and sit down") (Early Emerging)',
                    'Says at least 2-word phrases spontaneously (e.g. "more milk", "big car", "bye dada") (Expected Average)',
                    'Has vocabulary of at least 50 distinct spoken words (Average Benchmark)',
                    'Points to at least 4 named body parts and 4 familiar objects in picture book (Baseline Skill)',
                    'Repeats words overheard in conversations (Red-Flag Deficit)',
                    'Names familiar pictures in a book when asked "what is this?" (Red-Flag Deficit)'
                ],
                social: [
                    'Plays interactive role-play games with peers (e.g. playing restaurant or hospital) (Advanced)',
                    'Shows early awareness of personal ownership ("mine") and negotiates toys (Advanced)',
                    'Expresses empathy by comforting a sad or crying peer with a toy (Early Emerging)',
                    'Takes pride in achievements and shows enthusiasm ("look at me!") (Early Emerging)',
                    'Plays alongside other toddlers (parallel play) and watches what they do (Expected Average)',
                    'Notices when others are hurt or upset and looks concerned or offers hugs (Average Benchmark)',
                    'Demonstrates defiance and asserts independence ("no", "me do it") (Baseline Skill)',
                    'Enjoys interactive action rhymes and mimics actions in group songs (Red-Flag Deficit)',
                    'Shows wide range of emotions and transitions between activities with preparation (Red-Flag Deficit)'
                ]
            }
        },
        '36m': {
            label: '36 Months (3 Years)',
            minMonths: 30.1,
            maxMonths: 42,
            domains: {
                gross: [
                    'Hops on one foot 2 to 3 times consecutively without falling (Advanced)',
                    'Catches a large kicked or bounced ball with arms and chest (Advanced)',
                    'Walks down stairs alternating feet while holding railing (Early Emerging)',
                    'Balances on one foot for 3 to 5 seconds steadily (Early Emerging)',
                    'Pedals a tricycle or 3-wheel scooter across paved surface (Expected Average)',
                    'Walks up stairs alternating feet without holding handrail (Average Benchmark)',
                    'Jumps forward with both feet taking off and landing together (Baseline Skill)',
                    'Runs easily and climbs large playground slides independently (Red-Flag Deficit)',
                    'Walks in straight heel-to-toe line or carries cups of water without spilling (Red-Flag Deficit)'
                ],
                fine: [
                    'Draws a recognizable person with a head and 1–2 facial features or limbs (Advanced)',
                    'Cuts across a paper sheet with safety scissors along a line (Advanced)',
                    'Copies a cross (+) after demonstration (Early Emerging)',
                    'Builds a tower of 8 or more small blocks (Early Emerging)',
                    'Copies a circle (O) after being shown how (Expected Average)',
                    'Strings large beads or buttons on a lace or cord (Average Benchmark)',
                    'Puts on some clothes independently (loose jacket, pants, slip-on shoes) (Baseline Skill)',
                    'Unbuttons large buttons and zips pre-hooked zippers (Red-Flag Deficit)',
                    'Holds crayon or marker with tripod/finger grasp rather than fist (Red-Flag Deficit)'
                ],
                lang: [
                    'Speaks in 5- to 6-word complete sentences with plural nouns and prepositions (Advanced)',
                    'Understands concepts of size ("biggest"), quantity ("more"), and time ("yesterday") (Advanced)',
                    'Tells a simple sequence of events or recounts an experience from earlier (Early Emerging)',
                    'Speech is intelligible to unfamiliar adults >75% of the time (Early Emerging)',
                    'Converses in at least 2 to 3 back-and-forth verbal turns (Expected Average)',
                    'Asks questions starting with "who", "what", "where", or "why" (Average Benchmark)',
                    'Says own first name, age, and gender when asked (Baseline Skill)',
                    'Understands prepositions like "in", "on", and "under" (Red-Flag Deficit)',
                    'Follows 2- to 3-step instructions without reminder (Red-Flag Deficit)'
                ],
                social: [
                    'Negotiates solutions to peer conflicts ("you have it, then my turn") (Advanced)',
                    'Shows sophisticated imaginative play with complex storyline and roles (Advanced)',
                    'Cooperates with other children in associative play (builds castle together) (Early Emerging)',
                    'Shares toys with minimal adult prompting (Early Emerging)',
                    'Calms down within 10 minutes after parent departs in familiar care setting (Expected Average)',
                    'Notices and joins other children in play and shares toys (Average Benchmark)',
                    'Talks about feelings (happy, mad, scared) and recognizes feelings in others (Baseline Skill)',
                    'Shows wide range of facial expressions and social engagement (Red-Flag Deficit)',
                    'Dresses and undresses self with minimal adult assistance (Red-Flag Deficit)'
                ]
            }
        },
        '48m': {
            label: '48 Months (4 Years)',
            minMonths: 42.1,
            maxMonths: 54,
            domains: {
                gross: [
                    'Skips smoothly with alternating rhythm across room (Advanced)',
                    'Stands on one foot for 10 seconds or longer without tipping (Advanced)',
                    'Performs forward somersault on mat with adult supervision (Early Emerging)',
                    'Pumps legs on a playground swing to maintain momentum (Early Emerging)',
                    'Hops on one foot for 1 or 2 hops without losing balance (Expected Average)',
                    'Catches a large bounced ball with both hands most of the time (Average Benchmark)',
                    'Walks down stairs alternating feet without hand support (Baseline Skill)',
                    'Pours juice from small pitcher into cup with minimal spilling (Red-Flag Deficit)',
                    'Jumps over low obstacle (2–3 inches) and lands on both feet (Red-Flag Deficit)'
                ],
                fine: [
                    'Prints some legible capital letters of own first name (Advanced)',
                    'Draws a person with 4 to 6 identifiable body parts (head, eyes, body, arms, legs) (Advanced)',
                    'Copies a square (□) after viewing sample model (Early Emerging)',
                    'Cuts out a printed circle with child safety scissors (Early Emerging)',
                    'Holds pencil or crayon with mature dynamic tripod grasp (fingers/thumb) (Expected Average)',
                    'Uses safety scissors to cut paper along a straight line (Average Benchmark)',
                    'Buttons and unbuttons medium-sized buttons on shirts or coats (Baseline Skill)',
                    'Pours, cuts soft foods with plastic knife, and mashes own food (Red-Flag Deficit)',
                    'Builds complex structures with blocks, Legos, or interlocking toys (Red-Flag Deficit)'
                ],
                lang: [
                    'Recites nursery rhymes, songs, or recounts stories with clear beginning and end (Advanced)',
                    'Uses future and past tense correctly ("we will go", "we walked") (Advanced)',
                    'Speech is 100% understood by unfamiliar listeners and strangers (Early Emerging)',
                    'Answers complex questions ("what do you do when you are cold or hungry?") (Early Emerging)',
                    'Speaks in sentences of 4 or more words with complex vocabulary (Expected Average)',
                    'Tells simple stories from memory or pictures of past events (Average Benchmark)',
                    'Correctly uses pronouns ("he", "she", "they") and understands comparisons (Baseline Skill)',
                    'Understands basic concepts of opposites (big/little, fast/slow, heavy/light) (Red-Flag Deficit)',
                    'Follows 3-step multistage directions reliably (Red-Flag Deficit)'
                ],
                social: [
                    'Cooperates smoothly in group games with rules and handles losing gracefully (Advanced)',
                    'Shows high awareness of gender identity and family roles in dramatic play (Advanced)',
                    'Comforts friends who are hurt or crying without needing adult prompting (Early Emerging)',
                    'Plays mom, dad, or doctor in elaborate role-play with several children (Early Emerging)',
                    'Pretends to be something or someone else during imaginative play (Expected Average)',
                    'Asks to play with other children and invites friends to join games (Average Benchmark)',
                    'Likes to do new things independently and shows pride in original work (Baseline Skill)',
                    'Cooperates with routines and transitions smoothly without severe tantrums (Red-Flag Deficit)',
                    'Expresses wide range of emotions and articulates what caused feelings (Red-Flag Deficit)'
                ]
            }
        },
        '60m': {
            label: '60 Months (5 Years)',
            minMonths: 54.1,
            maxMonths: 84,
            domains: {
                gross: [
                    'Rides a 2-wheel bicycle without training wheels (Advanced)',
                    'Performs continuous jumping jacks or jump rope coordination (Advanced)',
                    'Hops forward on one foot for 6 or more consecutive hops (Early Emerging)',
                    'Catches a tennis-ball sized ball with hands rather than chest (Early Emerging)',
                    'Hops and skips smoothly with alternating feet (Expected Average)',
                    'Stands on one foot for 10 seconds or longer without touching down (Average Benchmark)',
                    'Swings on playground swing independently, pumping legs continuously (Baseline Skill)',
                    'Walks backwards toe-to-heel in straight balance beam line (Red-Flag Deficit)',
                    'Climbs ladders and plays actively on monkey bars or playground jungle gyms (Red-Flag Deficit)'
                ],
                fine: [
                    'Prints first and last name legibly with correct lowercase and capital letters (Advanced)',
                    'Ties shoelaces independently into bow knot (Advanced)',
                    'Copies a triangle (△) accurately after viewing sample (Early Emerging)',
                    'Cuts out intricate shapes from construction paper along curved lines (Early Emerging)',
                    'Prints some capital letters and numbers (1–10) legibly (Expected Average)',
                    'Draws a person with at least 6 distinct body parts (Average Benchmark)',
                    'Ties simple knots or zippers jackets independently from start (Baseline Skill)',
                    'Uses butter knife to spread butter and cut bread independently (Red-Flag Deficit)',
                    'Uses mature dynamic pencil grasp with dominant hand established (Red-Flag Deficit)'
                ],
                lang: [
                    'Reads simple phonetic words and recognizes rhyming word endings (Advanced)',
                    'Explains rules of a board game or complex sports game clearly to another (Advanced)',
                    'Uses past, present, and future tenses and conditional phrasing ("if/then") (Early Emerging)',
                    'Defines words in terms of their use ("a ball is something you throw") (Early Emerging)',
                    'Tells a structured story using full grammatical sentences and details (Expected Average)',
                    'Uses future tense (e.g. "We will go to the park and play after lunch") (Average Benchmark)',
                    'Speaks clearly with adult-like grammar and is 100% understood by strangers (Baseline Skill)',
                    'Counts 10 or more items accurately with 1-to-1 correspondence (Red-Flag Deficit)',
                    'Knows own full name, home address, and telephone number or birthday (Red-Flag Deficit)'
                ],
                social: [
                    'Serves as mediator or peacemaker during peer disagreements (Advanced)',
                    'Demonstrates deep empathy and helps younger children or pets with care (Advanced)',
                    'Shows good sportsmanship and abides by formal rules in board games (Early Emerging)',
                    'Expresses complex feelings like embarrassment, pride, and disappointment (Early Emerging)',
                    'Follows rules and takes turns willingly when playing games with others (Expected Average)',
                    'Sings, dances, or performs playfully for parents and audience (Average Benchmark)',
                    'Wants to please friends, be like friends, and shows loyal friendships (Baseline Skill)',
                    'Understands difference between real events and make-believe/pretend (Red-Flag Deficit)',
                    'Demonstrates independence in bathroom, handwashing, and dressing routines (Red-Flag Deficit)'
                ]
            }
        }
    };

    function determineOptimalMilestoneBracket(ageMonths) {
        if (ageMonths === null || !Number.isFinite(ageMonths) || ageMonths <= 2.5) return '2m';
        if (ageMonths <= 4.5) return '4m';
        if (ageMonths <= 7.5) return '6m';
        if (ageMonths <= 10.5) return '9m';
        if (ageMonths <= 15) return '12m';
        if (ageMonths <= 21) return '18m';
        if (ageMonths <= 30) return '24m';
        if (ageMonths <= 42) return '36m';
        if (ageMonths <= 54) return '48m';
        return '60m';
    }

    function renderPatientIdCard(patient) {
        activePatientData = patient;
        const patientName = fullName([
            patient.first_name,
            patient.middle_name,
            patient.last_name
        ]);
        const guardianName = fullName([
            patient.guardian_first_name,
            patient.guardian_middle_name,
            patient.guardian_last_name
        ]);

        const idEl = document.getElementById('medrecDrawerPatientId');
        if (idEl) {
            idEl.textContent = patient.patient_id ? String(patient.patient_id).padStart(8, '0') : '00000000';
        }
        const nameEl = document.getElementById('medrecDrawerPatientName');
        if (nameEl) nameEl.textContent = display(patientName, 'Patient Name');
        const bdateEl = document.getElementById('medrecDrawerBirthDate');
        if (bdateEl) bdateEl.textContent = formatDate(patient.birth_date);
        const sexEl = document.getElementById('medrecDrawerSex');
        if (sexEl) sexEl.textContent = display(patient.sex, '—');
        const btEl = document.getElementById('medrecDrawerBloodType');
        if (btEl) btEl.textContent = display(patient.blood_type, 'Unknown');
        const philEl = document.getElementById('medrecDrawerPhilhealth');
        if (philEl) philEl.textContent = display(patient.philhealth_no, 'N/A');

        const selectedAppointment = patient.selected_appointment || {};
        const appointmentSelect = document.getElementById('medrecDrawerAppointmentSelect');
        const appointments = Array.isArray(patient.appointments) ? patient.appointments : [];
        if (appointmentSelect) {
            appointmentSelect.replaceChildren();
            if (appointments.length === 0) {
                const emptyOption = document.createElement('option');
                emptyOption.value = '';
                emptyOption.textContent = 'No appointments available';
                emptyOption.disabled = true;
                emptyOption.selected = true;
                appointmentSelect.append(emptyOption);
                appointmentSelect.disabled = true;
            } else {
                appointments.forEach((appointment) => {
                    const option = document.createElement('option');
                    option.value = String(appointment.appointment_id);
                    const start = formatTime(appointment.start_time);
                    const end = formatTime(appointment.end_time);
                    const time = start === '—' ? 'Time unavailable' : `${start}${end === '—' ? '' : `–${end}`}`;
                    option.textContent = `${formatDate(appointment.appointment_date)} ${time} - ${display(appointment.service_name, 'Consultation')}`;
                    appointmentSelect.append(option);
                });
                appointmentSelect.value = String(
                    patient.selected_appointment_id
                    || selectedAppointment.appointment_id
                    || appointments[0].appointment_id
                );
                appointmentSelect.disabled = isWellnessEditing();
            }
        }

        const srvEl = document.getElementById('medrecDrawerService');
        if (srvEl) srvEl.textContent = display(selectedAppointment.service_name, patient.latest_service_name || 'Consultation');
        const dtEl = document.getElementById('medrecDrawerDate');
        if (dtEl) dtEl.textContent = formatDate(selectedAppointment.appointment_date || patient.latest_appointment_date);
        const startTime = formatTime(selectedAppointment.start_time || patient.latest_appointment_start_time);
        const endTime = formatTime(selectedAppointment.end_time || patient.latest_appointment_end_time);
        const tmEl = document.getElementById('medrecDrawerTime');
        if (tmEl) tmEl.textContent = startTime === '—' ? '—' : `${startTime}${endTime === '—' ? '' : ` – ${endTime}`}`;

        const remarks = String(selectedAppointment.remarks ?? patient.latest_appointment_remarks ?? '').trim();
        const remarksField = document.getElementById('medrecDrawerRemarksField');
        if (remarksField) {
            remarksField.hidden = remarks === '';
            const rmkEl = document.getElementById('medrecDrawerRemarks');
            if (rmkEl) rmkEl.textContent = remarks;
        }

        const address = String(patient.address || '').trim();
        const addressField = document.getElementById('medrecDrawerAddressField');
        if (addressField) {
            addressField.hidden = address === '';
            const addrEl = document.getElementById('medrecDrawerAddress');
            if (addrEl) addrEl.textContent = address;
        }

        const guardianField = document.getElementById('medrecDrawerGuardianCardField');
        if (guardianField) {
            guardianField.hidden = guardianName === '';
            const gNameEl = document.getElementById('medrecDrawerGuardianCardName');
            if (gNameEl) gNameEl.textContent = guardianName;
            const relationship = String(patient.guardian_relationship || '').trim();
            const gLabelEl = document.getElementById('medrecDrawerGuardianCardLabel');
            if (gLabelEl) {
                gLabelEl.textContent = `PARENT / GUARDIAN${relationship ? ` (${relationship.toUpperCase()})` : ''}`;
            }
        }

        const photoSection = document.getElementById('medrecDrawerPatientPhoto');
        if (photoSection) {
            photoSection.replaceChildren();
            const photoUrl = patient.patient_photo_url || patient.photo;
            if (photoUrl) {
                const image = document.createElement('img');
                image.className = 'ph-id-photo';
                image.src = photoUrl;
                image.alt = `Patient photo: ${display(patientName, 'Patient')}`;
                photoSection.append(image);
            } else {
                const placeholder = document.createElement('div');
                placeholder.className = 'ph-id-photo-placeholder';
                placeholder.setAttribute('aria-label', 'No patient photo available');
                const icon = document.createElement('i');
                icon.className = 'bi bi-person-fill';
                icon.setAttribute('aria-hidden', 'true');
                placeholder.append(icon);
                photoSection.append(placeholder);
            }
            window.PatientInformation?.setButton(
                photoSection.closest('.ph-national-id'),
                patient.patient_id || patient.patient_record_id
            );
        }
    }

    function populateMilestonesDisplay(encounter = {}) {
        const badge = document.getElementById('dispMilestoneBracketBadge');
        const list = document.getElementById('dispMilestonesList');
        if (!list) return;

        const birthDate = activePatientData?.birth_date || '';
        const ageMonths = computeChildAgeInMonths(birthDate);
        const bracketKey = determineOptimalMilestoneBracket(ageMonths);
        const bracketData = PEDIATRIC_MILESTONE_DATASETS[bracketKey] || PEDIATRIC_MILESTONE_DATASETS['12m'];

        if (badge) {
            badge.textContent = `${bracketData.label} (${ageMonths !== null ? formatAgeText(ageMonths) : '—'})`;
        }

        const sc = encounter.screenings || {};
        list.replaceChildren();

        const domainLabels = [
            { key: 'gross', label: 'Gross Motor', statusKey: 'gross_motor_status' },
            { key: 'fine', label: 'Fine Motor', statusKey: 'fine_motor_status' },
            { key: 'lang', label: 'Language', statusKey: 'language_status' },
            { key: 'social', label: 'Social', statusKey: 'social_emotional_status' }
        ];

        let hasAnyItem = false;
        domainLabels.forEach((d) => {
            const status = sc[d.statusKey] || 'Unspecified';
            const chip = document.createElement('span');
            let chipClass = 'chip-emerging';
            let icon = 'bi-dash-circle';

            if (status === 'Achieved for Age') {
                chipClass = 'chip-achieved';
                icon = 'bi-check-circle-fill';
            } else if (status === 'Delayed / Not Achieved') {
                chipClass = 'chip-delayed';
                icon = 'bi-exclamation-triangle-fill';
            }

            chip.className = `pediatrician-milestone-chip ${chipClass} chip-blue`;
            chip.innerHTML = `<i class="bi ${icon}"></i> <strong>${d.label}:</strong> ${status}`;
            list.append(chip);
            hasAnyItem = true;
        });

        if (!hasAnyItem) {
            list.innerHTML = '<em style="color:#64748b; font-size:12px;">No milestones recorded.</em>';
        }
    }

    function populateWellnessDisplay(encounter = {}) {
        const setDisp = (id, val) => {
            const el = document.getElementById(id);
            if (!el) return;
            const text = val !== null && val !== undefined && String(val).trim() !== ''
                ? String(val).trim()
                : '—';
            el.textContent = text;
        };

        const vt = encounter.vital_signs || {};

        const medrecVitalSignsContainer = document.getElementById('medrecWellnessVitalSignsRows');
        if (medrecVitalSignsContainer && window.VitalSignsTable) {
            medrecVitalSignsContainer.innerHTML = '';
            const dispTable = window.VitalSignsTable.mount(medrecVitalSignsContainer, {
                onChange: () => {} // No-op for read-only
            });
            if (dispTable) {
                dispTable.setValues({
                    vt_weight_kg: vt.weight_kg ?? '',
                    vt_height_cm: vt.height_cm ?? '',
                    vt_head_circumference_cm: vt.head_circumference_cm ?? '',
                    vt_temperature_c: vt.temperature_c ?? '',
                    vt_pulse_rate_bpm: vt.pulse_rate_bpm ?? '',
                    vt_respiratory_rate_per_min: vt.respiratory_rate_per_min ?? '',
                    vt_systolic_bp_mmhg: vt.systolic_bp_mmhg ?? '',
                    vt_diastolic_bp_mmhg: vt.diastolic_bp_mmhg ?? '',
                    vt_oxygen_saturation_pct: vt.oxygen_saturation_pct ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }

        setDisp('disp_vt_vital_notes', vt.notes || vt.vital_notes || '—');

        const pe = encounter.physical_exam || {};

        const medrecPhysicalExamContainer = document.getElementById('medrecWellnessPhysicalExamRows');
        if (medrecPhysicalExamContainer && window.PhysicalExamTable) {
            medrecPhysicalExamContainer.innerHTML = '';
            const dispTable = window.PhysicalExamTable.mount(medrecPhysicalExamContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    pe_general_appearance: pe.general_appearance ?? '',
                    pe_head_fontanelles: pe.head_fontanelles ?? '',
                    pe_eyes_red_reflex: pe.eyes_red_reflex ?? '',
                    pe_ears_nose_throat: pe.ears_nose_throat ?? '',
                    pe_teeth_and_gums: pe.teeth_and_gums ?? '',
                    pe_cardiovascular: pe.cardiovascular ?? '',
                    pe_respiratory_lungs: pe.respiratory_lungs ?? '',
                    pe_abdomen_and_umbilicus: pe.abdomen_and_umbilicus ?? '',
                    pe_genitourinary: pe.genitourinary ?? '',
                    pe_musculoskeletal_hips: pe.musculoskeletal_hips ?? '',
                    pe_spine_and_back: pe.spine_and_back ?? '',
                    pe_skin_and_integument: pe.skin_and_integument ?? '',
                    pe_neurological_reflexes: pe.neurological_reflexes ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }
        setDisp('disp_pe_exam_abnormal_notes', pe.exam_abnormal_notes || '—');

        const sc = encounter.screenings || {};
        populateMilestonesDisplay(encounter);

        const medrecDevelopmentalDomainContainer = document.getElementById('medrecWellnessDevelopmentalDomainRows');
        if (medrecDevelopmentalDomainContainer && window.DevelopmentalDomainTable) {
            medrecDevelopmentalDomainContainer.innerHTML = '';
            const dispTable = window.DevelopmentalDomainTable.mount(medrecDevelopmentalDomainContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    sc_gross_motor_status: sc.gross_motor_status ?? '',
                    sc_gross_motor_notes: sc.gross_motor_notes ?? '',
                    sc_fine_motor_status: sc.fine_motor_status ?? '',
                    sc_fine_motor_notes: sc.fine_motor_notes ?? '',
                    sc_language_status: sc.language_status ?? '',
                    sc_language_notes: sc.language_notes ?? '',
                    sc_social_emotional_status: sc.social_emotional_status ?? '',
                    sc_social_emotional_notes: sc.social_emotional_notes ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }

        const medrecClinicalScreeningContainer = document.getElementById('medrecWellnessClinicalScreeningRows');
        if (medrecClinicalScreeningContainer && window.ClinicalScreeningTable) {
            medrecClinicalScreeningContainer.innerHTML = '';
            const dispTable = window.ClinicalScreeningTable.mount(medrecClinicalScreeningContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    sc_mchat_autism_result: sc.mchat_autism_result ?? '',
                    sc_vision_screening_result: sc.vision_screening_result ?? '',
                    sc_hearing_screening_result: sc.hearing_screening_result ?? '',
                    sc_anemia_risk_level: sc.anemia_risk_level ?? '',
                    sc_lead_risk_level: sc.lead_risk_level ?? '',
                    sc_asq_developmental_result: sc.asq_developmental_result ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }

        let cleanRecsText = sc.screening_recommendations || '';
        if (cleanRecsText.startsWith('{') && cleanRecsText.endsWith('}')) {
            try {
                const parsed = JSON.parse(cleanRecsText);
                cleanRecsText = parsed.text || '';
            } catch {

            }
        }
        setDisp('disp_sc_screening_recommendations', cleanRecsText);

        const medrecImmunizationContainer = document.getElementById('medrecWellnessImmunizationRows');
        if (medrecImmunizationContainer && window.ImmunizationTableReadOnly) {
            medrecImmunizationContainer.innerHTML = '';
            const medrecImmTable = window.ImmunizationTableReadOnly.mount(medrecImmunizationContainer, {
                onChange: () => {}
            });
            if (medrecImmTable) {
                const imms = encounter.immunizations || [];
                if (imms.length > 0) {
                    medrecImmTable.setData(imms);
                }
                medrecImmTable.refreshLayout();
            }
        }

        const eh = encounter.encounter_history || encounter || {};

        const medrecEncounterContainer = document.getElementById('medrecWellnessEncounterHistoryRows');
        if (medrecEncounterContainer && window.EncounterHistoryTable) {
            medrecEncounterContainer.innerHTML = '';
            const dispTable = window.EncounterHistoryTable.mount(medrecEncounterContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    milestone_stage: eh.milestone_stage ?? '',
                    feeding_modality: eh.feeding_modality ?? '',
                    feeding_details: eh.feeding_details ?? '',
                    sleep_pattern: eh.sleep_pattern ?? '',
                    elimination_pattern: eh.elimination_pattern ?? '',
                    next_visit_target_date: eh.next_visit_target_date ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }

        setDisp('disp_anticipatory_guidance', encounter.anticipatory_guidance);
        setDisp('disp_clinical_assessment', encounter.clinical_assessment);
        setDisp('disp_treatment_plan', encounter.treatment_plan);

        const medrecPrescriptionsContainer = document.getElementById('medrecWellnessPrescriptionsRows');
        if (medrecPrescriptionsContainer && window.RxTableReadOnly) {
            medrecPrescriptionsContainer.innerHTML = '';
            const medrecRxTable = window.RxTableReadOnly.mount(medrecPrescriptionsContainer, {
                onChange: () => {}
            });
            if (medrecRxTable) {
                const rxs = encounter.prescriptions || [];
                if (rxs.length > 0) {
                    medrecRxTable.setData(rxs);
                }
                medrecRxTable.refreshLayout();
            }
        }

        updateActiveWeightDisplay();
    }

    const WHO_GROWTH_STANDARDS = {
        months: [0, 1, 2, 3, 4, 6, 8, 10, 12, 18, 24, 30, 36, 42, 48, 54, 60],
        boys: {
            weight: {
                p3:  [2.5, 3.4, 4.3, 5.0, 5.6, 6.4, 7.0, 7.5, 7.8, 8.8,  9.7, 10.5, 11.3, 12.0, 12.7, 13.4, 14.1],
                p15: [2.9, 3.9, 4.9, 5.7, 6.3, 7.2, 7.9, 8.4, 8.8, 9.9, 10.9, 11.8, 12.7, 13.5, 14.3, 15.1, 15.9],
                p50: [3.3, 4.5, 5.6, 6.4, 7.0, 7.9, 8.6, 9.2, 9.6, 10.9, 12.2, 13.3, 14.3, 15.3, 16.3, 17.3, 18.3],
                p85: [3.9, 5.1, 6.3, 7.2, 7.9, 8.8, 9.6, 10.2, 10.8, 12.2, 13.7, 15.0, 16.2, 17.4, 18.6, 19.8, 21.0],
                p97: [4.3, 5.7, 7.0, 7.9, 8.7, 9.7, 10.5, 11.2, 11.8, 13.3, 15.0, 16.5, 17.9, 19.3, 20.7, 22.0, 23.4]
            },
            height: {
                p3:  [46.3, 51.1, 54.7, 57.6, 60.0, 63.6, 66.5, 69.0, 71.3, 76.9,  81.7,  86.0,  89.8,  93.4,  96.7,  99.9, 102.9],
                p15: [47.9, 52.8, 56.4, 59.4, 61.8, 65.5, 68.5, 71.0, 73.4, 79.2,  84.1,  88.5,  92.4,  96.1,  99.6, 102.8, 105.9],
                p50: [49.9, 54.7, 58.4, 61.4, 63.9, 67.6, 70.6, 73.3, 75.7, 82.3,  87.8,  92.4,  96.5, 100.4, 103.9, 107.2, 110.3],
                p85: [51.8, 56.7, 60.5, 63.5, 66.0, 69.8, 72.8, 75.6, 78.1, 85.0,  90.9,  95.7,  99.9, 103.9, 107.5, 110.9, 114.1],
                p97: [53.4, 58.4, 62.2, 65.3, 67.8, 71.6, 74.7, 77.5, 80.2, 87.2,  93.2,  98.1, 102.5, 106.6, 110.3, 113.8, 117.1]
            },
            hc: {
                p3:  [32.1, 35.1, 37.0, 38.3, 39.4, 41.0, 42.2, 43.1, 43.8, 45.4,  46.4,  47.2,  47.8,  48.3,  48.8,  49.2,  49.5],
                p15: [33.1, 36.1, 38.0, 39.4, 40.5, 42.1, 43.3, 44.2, 44.9, 46.5,  47.5,  48.3,  49.0,  49.5,  50.0,  50.4,  50.8],
                p50: [34.5, 37.3, 39.1, 40.5, 41.6, 43.3, 44.5, 45.4, 46.1, 47.8,  48.8,  49.6,  50.3,  50.8,  51.3,  51.7,  52.1],
                p85: [35.8, 38.6, 40.4, 41.8, 42.9, 44.6, 45.8, 46.7, 47.4, 49.1,  50.2,  51.0,  51.7,  52.2,  52.7,  53.2,  53.5],
                p97: [36.9, 39.6, 41.5, 42.9, 44.0, 45.7, 46.9, 47.8, 48.6, 50.3,  51.4,  52.2,  52.9,  53.4,  53.9,  54.4,  54.8]
            }
        },
        girls: {
            weight: {
                p3:  [2.4, 3.2, 3.9, 4.5, 5.0, 5.7, 6.3, 6.7, 7.0, 8.1,  9.0,  9.8, 10.6, 11.3, 12.0, 12.7, 13.4],
                p15: [2.8, 3.6, 4.5, 5.2, 5.7, 6.5, 7.1, 7.6, 8.0, 9.1, 10.1, 11.0, 11.9, 12.7, 13.5, 14.3, 15.1],
                p50: [3.2, 4.2, 5.1, 5.8, 6.4, 7.3, 7.9, 8.5, 8.9, 10.2, 11.5, 12.6, 13.6, 14.6, 15.6, 16.6, 17.6],
                p85: [3.7, 4.8, 5.8, 6.6, 7.3, 8.2, 9.0, 9.6, 10.2, 11.6, 13.1, 14.4, 15.6, 16.8, 18.0, 19.2, 20.4],
                p97: [4.2, 5.4, 6.5, 7.5, 8.2, 9.3, 10.2, 10.9, 11.5, 13.0, 14.8, 16.3, 17.7, 19.1, 20.5, 21.9, 23.3]
            },
            height: {
                p3:  [45.4, 49.8, 53.0, 55.6, 57.8, 61.2, 64.0, 66.4, 68.6, 74.0,  79.3,  84.0,  88.0,  91.7,  95.2,  98.4, 101.4],
                p15: [47.1, 51.5, 54.8, 57.5, 59.8, 63.3, 66.2, 68.6, 70.8, 76.5,  81.9,  86.6,  90.8,  94.6,  98.1, 101.4, 104.5],
                p50: [49.1, 53.7, 57.1, 59.8, 62.1, 65.7, 68.7, 71.2, 73.5, 79.5,  85.2,  90.0,  94.3,  98.2, 101.8, 105.1, 108.3],
                p85: [51.2, 55.8, 59.4, 62.1, 64.5, 68.2, 71.3, 73.9, 76.3, 82.5,  88.6,  93.5,  97.9, 101.9, 105.6, 109.0, 112.2],
                p97: [52.9, 57.6, 61.1, 63.9, 66.3, 70.1, 73.2, 75.9, 78.4, 84.8,  91.1,  96.0, 100.5, 104.7, 108.4, 111.9, 115.1]
            },
            hc: {
                p3:  [31.5, 34.2, 35.8, 37.1, 38.1, 39.7, 40.9, 41.8, 42.5, 44.1,  45.1,  45.9,  46.6,  47.1,  47.6,  48.0,  48.4],
                p15: [32.5, 35.2, 36.9, 38.2, 39.2, 40.8, 42.0, 42.9, 43.6, 45.2,  46.2,  47.0,  47.7,  48.3,  48.8,  49.2,  49.6],
                p50: [33.9, 36.5, 38.3, 39.5, 40.6, 42.2, 43.4, 44.3, 45.0, 46.6,  47.6,  48.4,  49.1,  49.7,  50.2,  50.6,  51.0],
                p85: [35.3, 37.8, 39.6, 40.9, 41.9, 43.6, 44.8, 45.7, 46.4, 48.0,  49.1,  49.9,  50.6,  51.1,  51.6,  52.1,  52.4],
                p97: [36.2, 38.9, 40.7, 42.0, 43.0, 44.7, 45.9, 46.8, 47.6, 49.2,  50.3,  51.1,  51.8,  52.3,  52.8,  53.2,  53.6]
            }
        }
    };

    const WHO_SCHOOL_AGE_REFERENCE = window.PEDIA_WHO_GROWTH_REFERENCE_5_12;

    function getWhoSchoolAgeLms(sex, metric, ageMonths) {
        const sexKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const rows = WHO_SCHOOL_AGE_REFERENCE?.[sexKey]?.[metric];
        if (!rows || ageMonths < WHO_SCHOOL_AGE_REFERENCE.startMonth || ageMonths > WHO_SCHOOL_AGE_REFERENCE.endMonth) return null;

        const lowerIndex = Math.max(0, Math.floor(ageMonths - WHO_SCHOOL_AGE_REFERENCE.startMonth));
        const upperIndex = Math.min(lowerIndex + 1, rows.length - 1);
        const fraction = ageMonths - rows[lowerIndex][0];
        return [1, 2, 3].map((column) => rows[lowerIndex][column] + (rows[upperIndex][column] - rows[lowerIndex][column]) * fraction);
    }

    function whoLmsValue(lms, zScore) {
        const [lambda, median, coefficient] = lms;
        if (Math.abs(lambda) < 0.000001) return median * Math.exp(coefficient * zScore);
        return median * Math.pow(1 + lambda * coefficient * zScore, 1 / lambda);
    }

    function computePredicted12YearValue(sex, metric, zScoreNum) {
        const sexKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        if (!WHO_SCHOOL_AGE_REFERENCE?.[sexKey]) return '—';

        const heightRows = WHO_SCHOOL_AGE_REFERENCE[sexKey].height || [];
        const bmiRows = WHO_SCHOOL_AGE_REFERENCE[sexKey].bmi || [];
        const hRow144 = heightRows.find((r) => r[0] === 144);
        const bmiRow144 = bmiRows.find((r) => r[0] === 144);
        if (!hRow144) return '—';

        const z = Number.isFinite(zScoreNum) ? Math.max(-3, Math.min(3, zScoreNum)) : 0;
        const predHeightCm = whoLmsValue(hRow144.slice(1), z);

        if (metric === 'height') {
            return `${predHeightCm.toFixed(1)} cm`;
        }

        if (metric === 'weight') {
            if (!bmiRow144) return '—';
            const predBmi = whoLmsValue(bmiRow144.slice(1), z);
            const heightM = predHeightCm / 100;
            const predWeightKg = predBmi * (heightM * heightM);
            return `${predWeightKg.toFixed(1)} kg`;
        }

        return '—';
    }

    function computeWhoSchoolAgeStats(sex, metric, ageMonths, value) {
        if (!Number.isFinite(value) || value <= 0) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };
        const lms = getWhoSchoolAgeLms(sex, metric, ageMonths);
        if (!lms) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };

        const [lambda, median, coefficient] = lms;
        const zScore = Math.abs(lambda) < 0.000001
            ? Math.log(value / median) / coefficient
            : (Math.pow(value / median, lambda) - 1) / (lambda * coefficient);
        if (!Number.isFinite(zScore)) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };

        let interpretation = 'Within expected range';
        if (metric === 'bmi') {
            if (zScore < -3) interpretation = 'Severe thinness';
            else if (zScore < -2) interpretation = 'Thinness';
            else if (zScore <= 1) interpretation = 'Within expected range';
            else if (zScore <= 2) interpretation = 'Overweight';
            else if (zScore <= 3) interpretation = 'Obesity';
            else interpretation = 'Severe obesity';
        } else if (zScore < -3) {
            interpretation = 'Severe short stature';
        } else if (zScore < -2) {
            interpretation = 'Short stature';
        } else if (zScore > 2) {
            interpretation = 'Above expected range';
        }

        return { zScore: `${zScore >= 0 ? '+' : ''}${zScore.toFixed(2)}`, rawZ: zScore, interpretation };
    }

    function getGrowthMetricValue(metric, measurements) {
        if (metric === 'bmi') {
            const weightKg = parseFloat(measurements.weight_kg);
            const heightCm = parseFloat(measurements.height_cm);
            if (!Number.isFinite(weightKg) || !Number.isFinite(heightCm) || weightKg <= 0 || heightCm <= 0) return null;
            return weightKg / ((heightCm / 100) ** 2);
        }
        const field = metric === 'weight' ? 'weight_kg' : 'height_cm';
        const value = parseFloat(measurements[field]);
        return Number.isFinite(value) && value > 0 ? value : null;
    }

    function computeWhoGrowthStats(sex, metric, ageMonths, val) {
        if (val === null || val === undefined || isNaN(val) || val <= 0) {
            return { percentile: '—', zScore: '—', rawZ: 0, interp: '' };
        }
        const sKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const std = WHO_GROWTH_STANDARDS[sKey]?.[metric];
        if (!std) return { percentile: '—', zScore: '—', rawZ: 0, interp: '' };
        if (!Number.isFinite(ageMonths) || ageMonths < 0 || ageMonths > 60) {
            return { percentile: 'Not available', zScore: 'Not available', rawZ: 0, interp: '' };
        }

        const monthsArr = WHO_GROWTH_STANDARDS.months;
        const clampedAge = ageMonths;

        let idx = 0;
        while (idx < monthsArr.length - 1 && monthsArr[idx + 1] < clampedAge) {
            idx++;
        }
        const m0 = monthsArr[idx];
        const m1 = monthsArr[Math.min(idx + 1, monthsArr.length - 1)];
        const fraction = m1 > m0 ? (clampedAge - m0) / (m1 - m0) : 0;

        const lerp = (arr) => arr[idx] + (arr[Math.min(idx + 1, arr.length - 1)] - arr[idx]) * fraction;
        const p3 = lerp(std.p3);
        const p15 = lerp(std.p15);
        const p50 = lerp(std.p50);
        const p85 = lerp(std.p85);
        const p97 = lerp(std.p97);

        const stdDev = (p97 - p3) / 3.76 || 1;
        const z = (val - p50) / stdDev;
        const zFormatted = (z >= 0 ? '+' : '') + z.toFixed(2);

        let percentileStr = '';
        let interp = '';
        if (val < p3) {
            percentileStr = '< 3rd %ile';
            interp = metric === 'weight' ? 'Extremely Underweight' : 'Very Short';
        } else if (val < p15) {
            percentileStr = '3rd - 15th %ile';
            interp = metric === 'weight' ? 'Underweight' : 'Short';
        } else if (val <= p85) {
            percentileStr = '15th - 85th %ile (Healthy)';
            interp = 'Normal (Healthy)';
        } else if (val <= p97) {
            percentileStr = '85th - 97th %ile';
            interp = metric === 'weight' ? 'Overweight' : 'Above Average';
        } else {
            percentileStr = '> 97th %ile';
            interp = metric === 'weight' ? 'Obese' : 'Tall';
        }

        return {
            percentile: percentileStr,
            zScore: zFormatted,
            rawZ: z,
            interp
        };
    }

    function renderWhoGrowthChart(targetMode = 'disp', metricType = 'weight', encounter = {}) {
        const isDisp = targetMode === 'disp';
        const canvasId = isDisp ? 'dispWhoGrowthCanvas' : 'formWhoGrowthCanvas';
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        if (typeof window.Chart === 'undefined') {
            console.warn('Chart.js library is not loaded. Cannot render growth chart.');
            return;
        }

        encounter = encounter || currentEncounterData || {};
        const patient = activePatientData || encounter.patient || {};
        const sex = patient?.sex || 'Male';
        const birthDate = patient?.birth_date || '';
        const currentAgeMonths = computeChildAgeInMonths(birthDate);
        const completedAgeMonths = Number.isFinite(currentAgeMonths) ? Math.floor(currentAgeMonths) : null;
        const isUnderFive = completedAgeMonths !== null && completedAgeMonths <= 60;
        const ageSupported = isUnderFive;

        const sexLabel = document.getElementById(isDisp ? 'dispGrowthSexLabel' : 'formGrowthSexLabel');
        const ageLabel = document.getElementById(isDisp ? 'dispGrowthAgeLabel' : 'formGrowthAgeLabel');
        const pctLabel = document.getElementById(isDisp ? 'dispGrowthPercentileLabel' : 'formGrowthPercentileLabel');
        const zLabel = document.getElementById(isDisp ? 'dispGrowthZScoreLabel' : 'formGrowthZScoreLabel');
        const chartCard = canvas.closest('.pediatrician-wellness-growth-chart-card');
        const chartControls = chartCard?.querySelector('.pediatrician-wellness-growth-chart-controls');
        const chartWrap = canvas.closest('.pediatrician-wellness-growth-canvas-wrap');
        const rangeNotice = document.getElementById(isDisp ? 'dispWhoGrowthRangeNotice' : 'formWhoGrowthRangeNotice');
        const chartSubtitle = document.getElementById(isDisp ? 'dispWhoGrowthChartSubtitle' : 'formWhoGrowthChartSubtitle');
        const availableMetrics = new Set(['weight', 'height']);
        const metricLabels = { weight: 'Weight', height: 'Length / Height' };
        chartControls?.querySelectorAll('.pediatrician-growth-metric-btn').forEach((button) => {
            const isAvailable = ageSupported && availableMetrics.has(button.dataset.metric);
            button.hidden = !isAvailable;
            button.textContent = metricLabels[button.dataset.metric] || button.textContent;
        });
        if (chartControls) chartControls.hidden = !ageSupported;
        if (chartWrap) chartWrap.hidden = !ageSupported;
        if (rangeNotice) {
            rangeNotice.hidden = ageSupported;
            const ageDescription = Number.isFinite(currentAgeMonths)
                ? `The patient's age is ${formatAgeText(currentAgeMonths)}. `
                : 'The patient age is unavailable. ';
            rangeNotice.textContent = `${ageDescription}This standard WHO growth chart supports birth through 5 years (0–60 months).`;
        }
        if (chartSubtitle) {
            chartSubtitle.innerHTML = 'WHO Child Growth Standards (0–5 years / 0–60 months) • Latest official international reference standard (WHO MGRS). <a href="https://www.who.int/tools/child-growth-standards" target="_blank" rel="noopener noreferrer" class="pediatrician-growth-reference-link"><span>View official WHO Growth Reference</span> <i class="bi bi-box-arrow-up-right"></i></a>';
        }

        if (!availableMetrics.has(metricType)) {
            metricType = 'weight';
        }
        chartControls?.querySelectorAll('.pediatrician-growth-metric-btn').forEach((button) => {
            button.classList.toggle('active', button.dataset.metric === metricType);
        });
        if (isDisp) currentGrowthMetricDisp = metricType;
        else currentGrowthMetricForm = metricType;

        if (sexLabel) sexLabel.textContent = `Sex: ${sex}`;
        if (ageLabel) ageLabel.textContent = `Age: ${currentAgeMonths !== null ? formatAgeText(currentAgeMonths) : '—'}`;

        let activeMeasurements = {};
        if (isDisp) {
            activeMeasurements = encounter.vital_signs || {};
        } else {
            const form = document.getElementById('medrecWellnessForm');
            if (form) {
                activeMeasurements = {
                    weight_kg: form.elements.namedItem('vt_weight_kg')?.value,
                    height_cm: form.elements.namedItem('vt_height_cm')?.value
                };
            }
        }
        const activeVal = getGrowthMetricValue(metricType, activeMeasurements);

        if (!ageSupported) {
            if (pctLabel) pctLabel.textContent = 'Assessment: Not available';
            if (zLabel) zLabel.textContent = 'Z-Score: Not available';
            if (isDisp && dispGrowthChartInstance) {
                dispGrowthChartInstance.destroy();
                dispGrowthChartInstance = null;
            } else if (!isDisp && formGrowthChartInstance) {
                formGrowthChartInstance.destroy();
                formGrowthChartInstance = null;
            }
            return;
        }

        const referenceAgeMonths = Math.min(currentAgeMonths ?? 0, 60);
        const stats = computeWhoGrowthStats(sex, metricType, referenceAgeMonths, activeVal);
        if (pctLabel) pctLabel.textContent = `Status: ${stats.interp || 'Not available'}`;
        if (zLabel) {
            let comparisonText = 'Average';
            if (stats.rawZ <= -3) comparisonText = 'Much lower than average';
            else if (stats.rawZ <= -2) comparisonText = 'Lower than average';
            else if (stats.rawZ <= -1) comparisonText = 'Slightly below average';
            else if (stats.rawZ <= 1) comparisonText = 'Within average range';
            else if (stats.rawZ <= 2) comparisonText = 'Higher than average';
            else if (stats.rawZ > 2) comparisonText = 'Much higher than average';
            zLabel.textContent = `Comparison: ${activeVal ? comparisonText : '—'}`;
        }

        const sKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const std = WHO_GROWTH_STANDARDS[sKey]?.[metricType] || WHO_GROWTH_STANDARDS.boys.weight;
        const xMonths = WHO_GROWTH_STANDARDS.months;

        const metricConfigs = {
            weight: { unit: 'kg', label: 'Weight (kg)', yMin: 0, yMax: 26 },
            height: { unit: 'cm', label: 'Length / Height (cm)', yMin: 40, yMax: 125 }
        };
        const cfg = metricConfigs[metricType] || metricConfigs.weight;

        const patientPoints = [];
        const vitalsHistory = encounter.vitals_history || [];

        vitalsHistory.forEach((item) => {
            if (!item.measured_at && !item.created_at) return;
            const dateStr = item.measured_at || item.created_at;
            const histVal = getGrowthMetricValue(metricType, item);

            if (histVal && birthDate) {
                const bParts = String(birthDate).slice(0, 10).split('-').map(Number);
                const mParts = String(dateStr).slice(0, 10).split('-').map(Number);
                if (bParts.length === 3 && mParts.length === 3) {
                    const bDate = new Date(bParts[0], bParts[1] - 1, bParts[2]);
                    const mDate = new Date(mParts[0], mParts[1] - 1, mParts[2]);
                    const ageM = Math.max(0, (mDate - bDate) / (1000 * 60 * 60 * 24 * 30.4375));
                    if (ageM <= 60) {
                        const point = { x: parseFloat(ageM.toFixed(1)), y: histVal, date: dateStr.slice(0, 10) };
                        const duplicateIdx = patientPoints.findIndex((existing) => Math.abs(existing.x - point.x) < 0.1);
                        if (duplicateIdx >= 0) patientPoints[duplicateIdx] = point;
                        else patientPoints.push(point);
                    }
                }
            }
        });

        if (activeVal && currentAgeMonths !== null && Number.isFinite(currentAgeMonths)) {
            const activeAgeM = parseFloat(Math.min(currentAgeMonths, 60).toFixed(1));
            const existingIdx = patientPoints.findIndex((p) => Math.abs(p.x - activeAgeM) < 0.1);
            if (existingIdx >= 0) {
                patientPoints[existingIdx].y = activeVal;
            } else {
                patientPoints.push({ x: activeAgeM, y: activeVal, date: 'Today (Active Encounter)' });
            }
        }

        patientPoints.sort((a, b) => a.x - b.x);

        const isWeight = metricType === 'weight';
        const under5CurveSpecs = [
            {
                label: isWeight ? 'Extremely Obese' : 'Very Tall',
                values: std.p97.map((v, i) => v + (v - std.p85[i]) * 0.9),
                color: '#ef4444',
                dash: [4, 4],
                width: 1.2
            },
            {
                label: isWeight ? 'Obese' : 'Tall',
                values: std.p97,
                color: '#f97316',
                dash: [4, 4],
                width: 1.3
            },
            {
                label: isWeight ? 'Overweight' : 'Above Average',
                values: std.p85,
                color: '#eab308',
                width: 1.2
            },
            {
                label: 'Average (Healthy)',
                values: std.p50,
                color: '#10b981',
                width: 2.4
            },
            {
                label: isWeight ? 'Mildly Underweight' : 'Below Average',
                values: std.p15,
                color: '#38bdf8',
                width: 1.2
            },
            {
                label: isWeight ? 'Underweight' : 'Short',
                values: std.p3,
                color: '#f97316',
                dash: [4, 4],
                width: 1.3
            },
            {
                label: isWeight ? 'Extremely Underweight' : 'Very Short',
                values: std.p3.map((v, i) => Math.max(0.5, v - (std.p15[i] - v) * 0.9)),
                color: '#ef4444',
                dash: [4, 4],
                width: 1.2
            }
        ];

        const datasets = under5CurveSpecs.map((curve) => ({
            label: curve.label,
            data: xMonths.map((month, index) => ({ x: month, y: curve.values[index] })),
            borderColor: curve.color,
            borderWidth: curve.width || 1.3,
            borderDash: curve.dash || [],
            fill: false,
            tension: 0.32,
            pointRadius: 0,
            pointHitRadius: 6
        }));

        if (patientPoints.length > 0) {
            datasets.push({
                label: 'Patient Trajectory',
                data: patientPoints,
                borderColor: '#0284c7',
                backgroundColor: '#0284c7',
                borderWidth: 2.8,
                tension: 0.25,
                pointRadius: 6,
                pointHoverRadius: 9,
                pointBackgroundColor: '#0284c7',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2.5,
                fill: false,
                order: -1
            });
        }

        if (isDisp && dispGrowthChartInstance) {
            dispGrowthChartInstance.destroy();
            dispGrowthChartInstance = null;
        } else if (!isDisp && formGrowthChartInstance) {
            formGrowthChartInstance.destroy();
            formGrowthChartInstance = null;
        }

        const ctx = canvas.getContext('2d');
        const newChart = new window.Chart(ctx, {
            type: 'line',
            data: { datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 500,
                    easing: 'easeOutQuart'
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                },
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,
                        max: 60,
                        title: {
                            display: true,
                            text: 'Age (Completed Months, 0–5 Years)',
                            font: { size: 11.5, weight: '600', family: 'Inter, system-ui, sans-serif' },
                            color: '#64748b',
                            padding: { top: 8 }
                        },
                        ticks: {
                            stepSize: 6,
                            callback: (v) => `${v}m`,
                            color: '#64748b',
                            font: { size: 11, family: 'Inter, system-ui, sans-serif' }
                        },
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false
                        },
                        border: {
                            color: '#e2e8f0'
                        }
                    },
                    y: {
                        min: cfg.yMin,
                        max: cfg.yMax,
                        title: {
                            display: true,
                            text: `${cfg.label} (${sex})`,
                            font: { size: 11.5, weight: '600', family: 'Inter, system-ui, sans-serif' },
                            color: '#64748b',
                            padding: { bottom: 8 }
                        },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11, family: 'Inter, system-ui, sans-serif' },
                            callback: (v) => `${v} ${cfg.unit}`
                        },
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false
                        },
                        border: {
                            color: '#e2e8f0'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 14,
                            boxHeight: 3,
                            usePointStyle: false,
                            font: { size: 10.5, weight: '500', family: 'Inter, system-ui, sans-serif' },
                            color: '#475569',
                            padding: 10,
                            filter: (legendItem) => {
                                const t = legendItem.text || '';
                                return t.includes('Average') || t.includes('Overweight') || t.includes('Obese') || t.includes('Patient');
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.96)',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        borderColor: '#334155',
                        borderWidth: 1,
                        titleFont: { size: 12, weight: '700', family: 'Inter, system-ui, sans-serif' },
                        bodyFont: { size: 11, family: 'Inter, system-ui, sans-serif' },
                        padding: { top: 9, bottom: 9, left: 12, right: 12 },
                        cornerRadius: 8,
                        boxPadding: 4,
                        callbacks: {
                            title: (items) => {
                                if (!items || items.length === 0) return '';
                                const xVal = items[0].parsed.x;
                                return `Age: ${xVal.toFixed(1)} Months (${formatAgeText(xVal)})`;
                            },
                            afterTitle: (items) => {
                                if (!items || items.length === 0) return [];
                                const xVal = items[0].parsed.x;
                                const pt = patientPoints.find((p) => Math.abs(p.x - xVal) < 0.2)
                                    || (activeVal && currentAgeMonths !== null && Math.abs(currentAgeMonths - xVal) < 1.0 ? { y: activeVal } : null);
                                if (!pt) return [];
                                return [
                                    `● Patient Value: ${pt.y.toFixed(2)} ${cfg.unit}`
                                ];
                            },
                            label: () => null,
                            afterBody: (items) => {
                                if (!items || items.length === 0) return [];
                                const xVal = items[0].parsed.x;
                                const clampedAge = Math.max(0, Math.min(xVal, 60));
                                const monthsArr = WHO_GROWTH_STANDARDS.months;
                                let idx = 0;
                                while (idx < monthsArr.length - 1 && monthsArr[idx + 1] < clampedAge) idx++;
                                const m0 = monthsArr[idx];
                                const m1 = monthsArr[Math.min(idx + 1, monthsArr.length - 1)];
                                const frac = m1 > m0 ? (clampedAge - m0) / (m1 - m0) : 0;
                                const getLerp = (arr) => arr[idx] + (arr[Math.min(idx + 1, arr.length - 1)] - arr[idx]) * frac;

                                const p50 = getLerp(std.p50);
                                const p85 = getLerp(std.p85);
                                const p97 = getLerp(std.p97);
                                const p15 = getLerp(std.p15);
                                const p3 = getLerp(std.p3);
                                const extTop = p97 + (p97 - p85) * 0.9;
                                const extBtm = Math.max(0.5, p3 - (p15 - p3) * 0.9);

                                const pt = patientPoints.find((p) => Math.abs(p.x - xVal) < 0.2)
                                    || (activeVal && currentAgeMonths !== null && Math.abs(currentAgeMonths - xVal) < 1.0 ? { y: activeVal } : null);
                                const patientY = pt?.y ?? null;
                                const isWt = metricType === 'weight';

                                const tiers = [
                                    {
                                        key: 'ext_top',
                                        badge: '🔴',
                                        color: '#ef4444',
                                        name: isWt ? 'Extremely Obese' : 'Very Tall',
                                        val: extTop,
                                        isCurrent: patientY !== null && patientY > p97
                                    },
                                    {
                                        key: 'obese',
                                        badge: '🟠',
                                        color: '#f97316',
                                        name: isWt ? 'Obese' : 'Tall',
                                        val: p97,
                                        isCurrent: patientY !== null && patientY > p85 && patientY <= p97
                                    },
                                    {
                                        key: 'overweight',
                                        badge: '🟡',
                                        color: '#eab308',
                                        name: isWt ? 'Overweight' : 'Above Average',
                                        val: p85,
                                        isCurrent: patientY !== null && patientY > p50 && patientY <= p85
                                    },
                                    {
                                        key: 'average',
                                        badge: '🟢',
                                        color: '#10b981',
                                        name: 'Average (Healthy)',
                                        val: p50,
                                        isCurrent: patientY !== null && patientY >= p15 && patientY <= p50
                                    },
                                    {
                                        key: 'mild_under',
                                        badge: '🔵',
                                        color: '#38bdf8',
                                        name: isWt ? 'Mildly Underweight' : 'Below Average',
                                        val: p15,
                                        isCurrent: patientY !== null && patientY >= p3 && patientY < p15
                                    },
                                    {
                                        key: 'under',
                                        badge: '🟠',
                                        color: '#f97316',
                                        name: isWt ? 'Underweight' : 'Short',
                                        val: p3,
                                        isCurrent: patientY !== null && patientY < p3 && patientY >= extBtm
                                    },
                                    {
                                        key: 'ext_under',
                                        badge: '🔴',
                                        color: '#ef4444',
                                        name: isWt ? 'Extremely Underweight' : 'Very Short',
                                        val: extBtm,
                                        isCurrent: patientY !== null && patientY < extBtm
                                    }
                                ];

                                return tiers.map((tier) => {
                                    const indicator = tier.isCurrent ? '  ◄ CURRENT PATIENT STATE' : '';
                                    const arrow = tier.isCurrent ? '▶ ' : '   ';
                                    return `${arrow}${tier.badge} ${tier.name}: ${tier.val.toFixed(1)} ${cfg.unit}${indicator}`;
                                });
                            }
                        }
                    }
                }
            }
        });

        if (isDisp) {
            dispGrowthChartInstance = newChart;
        } else {
            formGrowthChartInstance = newChart;
        }
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.pediatrician-growth-metric-btn');
        if (!btn) return;
        const target = btn.dataset.target;
        const metric = btn.dataset.metric;
        if (!metric) return;
        if (target === 'disp') {
            currentGrowthMetricDisp = metric;
            document.querySelectorAll('.pediatrician-growth-metric-btn[data-target="disp"]').forEach((b) => {
                b.classList.toggle('active', b === btn);
            });
            renderWhoGrowthChart('disp', currentGrowthMetricDisp, currentEncounterData);
        } else if (target === 'form') {
            currentGrowthMetricForm = metric;
            document.querySelectorAll('.pediatrician-growth-metric-btn[data-target="form"]').forEach((b) => {
                b.classList.toggle('active', b === btn);
            });
            renderWhoGrowthChart('form', currentGrowthMetricForm, currentEncounterData);
        }
    });


    function isWellnessEditing() {
        const formEl = document.getElementById('medrecWellnessForm');
        return !!(formEl && !formEl.hidden && formEl.style.display !== 'none');
    }

    function setTopWellnessActionMode(isEdit) {
        const btn = document.getElementById('medrecWellnessEditBtn');
        if (!btn) return;

        const icon = btn.querySelector('i');
        const label = btn.querySelector('span');

        btn.hidden = false;
        btn.classList.toggle('is-cancel', isEdit);
        if (icon) icon.className = isEdit ? 'bi bi-x-circle' : 'bi bi-pencil-square';
        if (label) label.textContent = isEdit ? 'Cancel' : 'Edit';
        btn.setAttribute('aria-label', isEdit
            ? 'Cancel editing the Patient Wellness Record'
            : 'Edit the Patient Wellness Record');
        btn.setAttribute('title', isEdit
            ? 'Discard changes and stop editing the Patient Wellness Record'
            : 'Edit the Patient Wellness Record');
    }

    function setWellnessEditMode(isEdit) {
        const displayEl = document.getElementById('medrecDrawerWellnessDisplay');
        const formEl = document.getElementById('medrecWellnessForm');
        const feedback = document.getElementById('medrecWellnessFeedback');
        const appointmentSelect = document.getElementById('medrecDrawerAppointmentSelect');

        if (activePatientData?.patient_id) {
            window.DrawerStateManager?.setData('patientRecordDrawer', {
                patientId: Number(activePatientData.patient_id),
                appointmentId: Number(appointmentSelect?.value || activePatientData.selected_appointment_id || 0),
                editing: isEdit
            });
        }

        if (appointmentSelect) appointmentSelect.disabled = isEdit || !activePatientData?.appointments?.length;

        if (feedback) {
            feedback.textContent = '';
            feedback.className = 'pediatrician-wellness-feedback';
        }

        if (isEdit) {
            if (displayEl) displayEl.style.display = 'none';
            if (formEl) {
                formEl.hidden = false;
                formEl.style.display = 'flex';
            }
            setTopWellnessActionMode(true);
            populateWellnessForm(currentEncounterData);
            setTimeout(() => {
                renderWhoGrowthChart('form', currentGrowthMetricForm, currentEncounterData);
            }, 60);
        } else {
            if (formEl) {
                formEl.hidden = true;
                formEl.style.display = 'none';
            }
            if (displayEl) {
                displayEl.hidden = false;
                displayEl.style.display = 'flex';
            }
            setTopWellnessActionMode(false);
            setTimeout(() => {
                renderWhoGrowthChart('disp', currentGrowthMetricDisp, currentEncounterData);
            }, 60);
        }
    }

    function getDoseReference() {
        const rx = window.RxControl;
        const patient = activePatientData || {};
        const visitDate = patient.selected_appointment?.appointment_date || patient.latest_appointment_date;
        const ageMonths = rx ? rx.ageInMonths(patient.birth_date, visitDate) : null;
        const weight = (ageMonths !== null && rx) ? rx.doseWeight(patient.sex, ageMonths) : null;
        return {
            kg: weight ? weight.kg : 0,
            ageText: ageMonths !== null ? rx.formatAge(ageMonths) : 'Age unavailable',
            source: weight ? weight.source : 'Patient age unavailable, so no reference weight is set.'
        };
    }

    function getDoseWeight() {
        return getDoseReference().kg;
    }

    function updateActiveWeightDisplay() {
        const ref = getDoseReference();
        const ageEl = document.getElementById('wellness_rx_active_age_display');
        const displayEl = document.getElementById('wellness_rx_active_weight_display');
        if (ageEl) ageEl.textContent = ref.ageText;
        if (displayEl) {
            displayEl.textContent = ref.kg > 0 ? `${ref.kg.toFixed(3)} kg` : '— kg';
            displayEl.title = ref.source;
        }
    }

    function getRxTable() {
        const container = document.getElementById('wellnessPrescriptionRows');
        if (!container) return null;
        return window.RxTable?.mount(container, {
            getWeight: () => getDoseWeight()
        }) || null;
    }

    function getDomainStatusFromAchievedCount(achievedCount, total) {
        if (!total || total <= 0) return 'On Track for Age';
        if (total === 9) {
            if (achievedCount >= 9) return 'Well Ahead for Age';
            if (achievedCount >= 7) return 'Ahead for Age';
            if (achievedCount >= 5) return 'Developing Well';
            if (achievedCount >= 4) return 'On Track for Age';
            if (achievedCount >= 2) return 'Needs Practice / Monitor';
            if (achievedCount === 1) return 'Behind for Age';
            return 'Significantly Behind for Age';
        }
        const ratio = achievedCount / total;
        if (ratio >= 0.95) return 'Well Ahead for Age';
        if (ratio >= 0.75) return 'Ahead for Age';
        if (ratio >= 0.55) return 'Developing Well';
        if (ratio >= 0.40) return 'On Track for Age';
        if (ratio >= 0.22) return 'Needs Practice / Monitor';
        if (ratio > 0) return 'Behind for Age';
        return 'Significantly Behind for Age';
    }

    function generateMilestoneClinicalNotes(status, achievedTitles, unachievedTitles) {
        if (!achievedTitles || achievedTitles.length === 0) {
            return `${status}: Critical developmental delay observed; unable to demonstrate fundamental baseline skills. Pediatric developmental intervention recommended.`;
        }

        const achievedSummary = achievedTitles.slice(0, 3).join(', ');
        if (status === 'Well Ahead for Age' || status === 'Ahead for Age' || status === 'Significantly Advanced' || status === 'Advanced') {
            return `${status}: Displays advanced milestone competencies beyond expected age bracket (${achievedSummary}). Mastery demonstrated across evaluated tasks.`;
        }
        if (status === 'Developing Well' || status === 'Early Emerging') {
            return `${status}: Demonstrates progress toward emerging developmental skills (${achievedSummary}). Positive developmental progression noted.`;
        }
        if (status === 'On Track for Age' || status === 'Average / Expected for Age') {
            return `${status}: Age-appropriate milestone development confirmed (${achievedSummary}). Functioning consistently at age baseline.`;
        }
        if (status === 'Needs Practice / Monitor' || status === 'Mild Delay') {
            const missingSummary = unachievedTitles && unachievedTitles.length > 0 ? ` Lacks expected age competencies (${unachievedTitles.slice(0, 2).join(', ')}).` : '';
            return `${status}: Partial achievement (${achievedSummary}).${missingSummary} Continue active stimulation and monitor progress.`;
        }
        if (status === 'Behind for Age' || status === 'Moderate Delay') {
            const missingSummary = unachievedTitles && unachievedTitles.length > 0 ? ` Red-flag deficit noted in baseline skills (${unachievedTitles.slice(0, 2).join(', ')}).` : '';
            return `${status}: Limited milestone acquisition (${achievedSummary}).${missingSummary} Clinical follow-up advised.`;
        }
        return `${status}: Significant developmental gap noted. Further formal developmental evaluation recommended.`;
    }

    function syncMilestoneDomainStatus(domainKey) {
        const form = document.getElementById('medrecWellnessForm');
        if (!form) return;

        const domainCard = document.querySelector(`.pediatrician-wellness-milestone-domain-card[data-domain="${domainKey}"]`);
        if (!domainCard) return;

        const checkboxes = domainCard.querySelectorAll('.pediatrician-wellness-milestone-checkbox');
        const total = checkboxes.length;
        if (total === 0) return;

        let achievedCount = 0;
        const achievedTitles = [];
        const unachievedTitles = [];
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                achievedCount++;
                achievedTitles.push(cb.value);
            } else {
                unachievedTitles.push(cb.value);
            }
        });

        const scoreBadge = domainCard.querySelector('.pediatrician-wellness-milestone-domain-score');
        if (scoreBadge) {
            scoreBadge.textContent = `${achievedCount}/${total} Achieved`;
        }

        const targetStatus = getDomainStatusFromAchievedCount(achievedCount, total);

        const statusFieldMap = {
            gross: 'sc_gross_motor_status',
            fine: 'sc_fine_motor_status',
            lang: 'sc_language_status',
            social: 'sc_social_emotional_status'
        };

        const notesFieldMap = {
            gross: 'sc_gross_motor_notes',
            fine: 'sc_fine_motor_notes',
            lang: 'sc_language_notes',
            social: 'sc_social_emotional_notes'
        };

        const statusSelect = form.elements.namedItem(statusFieldMap[domainKey]);
        if (statusSelect) {
            statusSelect.value = targetStatus;
        }

        const notesInput = form.elements.namedItem(notesFieldMap[domainKey]);
        if (notesInput && (!notesInput.value || notesInput.dataset.autoGenerated === 'true')) {
            notesInput.value = generateMilestoneClinicalNotes(targetStatus, achievedTitles, unachievedTitles);
            notesInput.dataset.autoGenerated = 'true';
        }
    }

    function renderMilestoneChecklist(encounter = {}) {
        const domainsContainer = document.getElementById('milestoneChecklistDomains');
        const activeAgeBadge = document.getElementById('milestoneActiveAgeBadge');
        const bracketSelect = document.getElementById('milestoneBracketSelect');
        if (!domainsContainer) return;

        const birthDate = activePatientData?.birth_date || '';
        const ageMonths = computeChildAgeInMonths(birthDate);

        if (activeAgeBadge) {
            activeAgeBadge.textContent = ageMonths !== null ? formatAgeText(ageMonths) : 'Age unspecified';
        }

        let savedMilestoneMap = {};
        const sc = encounter.screenings || {};
        if (sc.screening_recommendations) {
            try {
                if (sc.screening_recommendations.startsWith('{') && sc.screening_recommendations.endsWith('}')) {
                    const parsed = JSON.parse(sc.screening_recommendations);
                    if (parsed && typeof parsed.milestones === 'object') {
                        savedMilestoneMap = parsed.milestones;
                    }
                    if (parsed && parsed.bracket && bracketSelect && !bracketSelect.dataset.userChanged) {
                        bracketSelect.value = parsed.bracket;
                    }
                }
            } catch {

            }
        }

        let bracketKey = bracketSelect?.value || 'auto';
        if (bracketKey === 'auto') {
            bracketKey = determineOptimalMilestoneBracket(ageMonths);
        }

        const bracketData = PEDIATRIC_MILESTONE_DATASETS[bracketKey] || PEDIATRIC_MILESTONE_DATASETS['12m'];
        domainsContainer.replaceChildren();

        const domainConfigs = [
            { key: 'gross', title: 'Gross Motor', icon: 'bi-person-walking' },
            { key: 'fine', title: 'Fine Motor', icon: 'bi-hand-index-thumb' },
            { key: 'lang', title: 'Language & Speech', icon: 'bi-chat-dots' },
            { key: 'social', title: 'Social & Emotional', icon: 'bi-emoji-smile' }
        ];

        domainConfigs.forEach((dom) => {
            const items = bracketData.domains[dom.key] || [];
            const card = document.createElement('div');
            card.className = 'pediatrician-wellness-milestone-domain-card';
            card.dataset.domain = dom.key;

            let achievedCount = 0;
            const rowsHtml = items.map((itemText, idx) => {
                const itemKey = `${bracketKey}_${dom.key}_${idx}`;
                let isChecked = savedMilestoneMap[itemKey] === true;
                if (savedMilestoneMap[itemKey] === undefined && sc[`${dom.key === 'lang' ? 'language' : dom.key === 'social' ? 'social_emotional' : dom.key + '_motor'}_status`] === 'Average / Expected for Age' && idx >= 4) {
                    isChecked = true;
                }
                if (isChecked) achievedCount++;

                let pillHtml = '';
                if (idx === 0 || idx === 1) {
                    pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +3</span>';
                } else if (idx === 2 || idx === 3) {
                    pillHtml = '<span class="milestone-tier-pill tier-emg">Emg +2</span>';
                } else if (idx === 4 || idx === 5) {
                    pillHtml = '<span class="milestone-tier-pill tier-avg">Avg Benchmark</span>';
                } else if (idx === 6 || idx === 7) {
                    pillHtml = '<span class="milestone-tier-pill tier-base">Base -2</span>';
                } else {
                    pillHtml = '<span class="milestone-tier-pill tier-redflag">Deficit -3</span>';
                }

                return `
                    <label class="pediatrician-wellness-milestone-item-row${isChecked ? ' is-achieved' : ''}">
                        <input type="checkbox" class="pediatrician-wellness-milestone-checkbox" data-milestone-key="${itemKey}" data-item-idx="${idx}" data-domain="${dom.key}" value="${itemText}" ${isChecked ? 'checked' : ''}>
                        ${pillHtml}
                        <span class="pediatrician-wellness-milestone-item-text">${itemText}</span>
                    </label>
                `;
            }).join('');

            card.innerHTML = `
                <div class="pediatrician-wellness-milestone-domain-header">
                    <h6><i class="bi ${dom.icon}"></i> ${dom.title}</h6>
                    <span class="pediatrician-wellness-milestone-domain-score">${achievedCount}/${items.length} Achieved</span>
                </div>
                <div class="pediatrician-wellness-milestone-item-list">
                    ${rowsHtml}
                </div>
            `;

            domainsContainer.append(card);
        });

        domainsContainer.querySelectorAll('.pediatrician-wellness-milestone-checkbox').forEach((cb) => {
            cb.addEventListener('change', (e) => {
                const row = e.target.closest('.pediatrician-wellness-milestone-item-row');
                if (row) {
                    row.classList.toggle('is-achieved', e.target.checked);
                }
                const domKey = e.target.dataset.domain;
                if (domKey) {
                    syncMilestoneDomainStatus(domKey);
                }
            });
        });
    }

    function populateWellnessForm(encounter = {}) {
        const form = document.getElementById('medrecWellnessForm');
        if (!form) return;

        form.reset();

        const setVal = (name, val) => {
            const el = form.elements.namedItem(name);
            if (el) el.value = val !== null && val !== undefined ? String(val) : '';
        };

        setVal('milestone_stage', encounter.milestone_stage || '');
        setVal('feeding_modality', encounter.feeding_modality || '');
        setVal('feeding_details', encounter.feeding_details || '');
        setVal('sleep_pattern', encounter.sleep_pattern || '');
        setVal('elimination_pattern', encounter.elimination_pattern || '');
        setVal('next_visit_target_date', encounter.next_visit_target_date || '');
        setVal('anticipatory_guidance', encounter.anticipatory_guidance || '');
        setVal('clinical_assessment', encounter.clinical_assessment || '');
        setVal('treatment_plan', encounter.treatment_plan || '');

        const pe = encounter.physical_exam || {};
        setVal('pe_general_appearance', pe.general_appearance || '');
        setVal('pe_head_fontanelles', pe.head_fontanelles || '');
        setVal('pe_eyes_red_reflex', pe.eyes_red_reflex || '');
        setVal('pe_ears_nose_throat', pe.ears_nose_throat || '');
        setVal('pe_teeth_and_gums', pe.teeth_and_gums || '');
        setVal('pe_cardiovascular', pe.cardiovascular || '');
        setVal('pe_respiratory_lungs', pe.respiratory_lungs || '');
        setVal('pe_abdomen_and_umbilicus', pe.abdomen_and_umbilicus || '');
        setVal('pe_genitourinary', pe.genitourinary || '');
        setVal('pe_musculoskeletal_hips', pe.musculoskeletal_hips || '');
        setVal('pe_spine_and_back', pe.spine_and_back || '');
        setVal('pe_skin_and_integument', pe.skin_and_integument || '');
        setVal('pe_neurological_reflexes', pe.neurological_reflexes || '');
        setVal('pe_exam_abnormal_notes', pe.exam_abnormal_notes || '');

        const sc = encounter.screenings || {};
        setVal('sc_gross_motor_status', sc.gross_motor_status || '');
        setVal('sc_gross_motor_notes', sc.gross_motor_notes || '');
        setVal('sc_fine_motor_status', sc.fine_motor_status || '');
        setVal('sc_fine_motor_notes', sc.fine_motor_notes || '');
        setVal('sc_language_status', sc.language_status || '');
        setVal('sc_language_notes', sc.language_notes || '');
        setVal('sc_social_emotional_status', sc.social_emotional_status || '');
        setVal('sc_social_emotional_notes', sc.social_emotional_notes || '');
        setVal('sc_asq_developmental_result', sc.asq_developmental_result || '');
        setVal('sc_mchat_autism_result', sc.mchat_autism_result || '');
        setVal('sc_vision_screening_result', sc.vision_screening_result || '');
        setVal('sc_hearing_screening_result', sc.hearing_screening_result || '');
        setVal('sc_anemia_risk_level', sc.anemia_risk_level || '');
        setVal('sc_lead_risk_level', sc.lead_risk_level || '');

        let cleanFormRecs = sc.screening_recommendations || '';
        if (cleanFormRecs.startsWith('{') && cleanFormRecs.endsWith('}')) {
            try {
                const parsed = JSON.parse(cleanFormRecs);
                cleanFormRecs = parsed.text || '';
            } catch {

            }
        }
        setVal('sc_screening_recommendations', cleanFormRecs);

        renderMilestoneChecklist(encounter);

        const imms = encounter.immunizations || [];
        const imm = imms.length > 0 ? imms[0] : {};
        setVal('im_vaccine_name', imm.vaccine_name || '');
        setVal('im_dose_number', imm.dose_number || '');
        setVal('im_lot_number', imm.lot_number || '');
        setVal('im_expiration_date', imm.expiration_date || '');
        setVal('im_injection_site', imm.injection_site || '');
        setVal('im_administered_date', imm.administered_date || '');
        setVal('im_reaction_notes', imm.reaction_notes || '');

        const vt = encounter.vital_signs || {};
        setVal('vt_weight_kg', vt.weight_kg ?? '');
        setVal('vt_height_cm', vt.height_cm ?? '');
        setVal('vt_head_circumference_cm', vt.head_circumference_cm ?? '');
        setVal('vt_temperature_c', vt.temperature_c ?? '');
        setVal('vt_pulse_rate_bpm', vt.pulse_rate_bpm ?? '');
        setVal('vt_respiratory_rate_per_min', vt.respiratory_rate_per_min ?? '');
        setVal('vt_systolic_bp_mmhg', vt.systolic_bp_mmhg ?? '');
        setVal('vt_diastolic_bp_mmhg', vt.diastolic_bp_mmhg ?? '');
        setVal('vt_oxygen_saturation_pct', vt.oxygen_saturation_pct ?? '');
        setVal('vt_vital_notes', vt.notes || vt.vital_notes || '');

        const rxTable = getRxTable();
        const rxToggle = document.getElementById('wellness_has_prescriptions');
        const rxFields = document.getElementById('wellnessPrescriptionFields');
        const rxs = encounter.prescriptions || [];
        if (rxTable) {
            rxTable.setData(rxs);
            if (rxToggle) rxToggle.checked = rxs.length > 0;
            if (rxFields) rxFields.hidden = rxs.length === 0;
        }

        updateActiveWeightDisplay();
    }

    function confirmSaveWellnessData(patient) {
        const patientName = fullName([
            patient?.first_name,
            patient?.middle_name,
            patient?.last_name
        ]) || 'this patient';

        const title = 'Confirm update to patient medical record?';
        const text = `Are you sure you want to update the documented medical and wellness records for ${patientName}?`;
        const options = {
            title,
            text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Update Medical Record',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0284c7',
            reverseButtons: true
        };

        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire(options).then((result) => result.isConfirmed);
        }
        return Promise.resolve(window.confirm(`${title}\n${text}`));
    }

    async function handleWellnessSubmit(event) {
        event.preventDefault();
        if (wellnessSaving || !activePatientData) return;

        const appointmentId = activePatientData.latest_appointment_id;
        if (!appointmentId) {
            if (window.Alert && typeof window.Alert.toastError === 'function') {
                window.Alert.toastError('No associated appointment found to link this medical record.');
            } else if (window.Swal) {
                window.Swal.fire({ icon: 'error', title: 'Error', text: 'No appointment found to link this medical record.' });
            } else {
                alert('No appointment found to link this medical record.');
            }
            return;
        }

        const confirmed = await confirmSaveWellnessData(activePatientData);
        if (!confirmed) return;

        const form = event.target;
        const feedback = document.getElementById('medrecWellnessFeedback');
        const submitBtn = document.getElementById('medrecWellnessSubmitBtn');
        const endpoint = document.querySelector('meta[name="pediatrician-clinical-encounter-url"]')?.content || '/api/pediatrician/appointment/clinical-encounter';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        wellnessSaving = true;
        if (submitBtn) submitBtn.disabled = true;
        if (feedback) {
            feedback.textContent = 'Saving medical record updates…';
            feedback.className = 'pediatrician-wellness-feedback';
        }

        const getVal = (name) => {
            const el = form.elements.namedItem(name);
            return el ? el.value.trim() : '';
        };

        const payload = {
            appointment_id: Number(appointmentId),
            action: 'save',
            milestone_stage: getVal('milestone_stage'),
            feeding_modality: getVal('feeding_modality'),
            feeding_details: getVal('feeding_details'),
            sleep_pattern: getVal('sleep_pattern'),
            elimination_pattern: getVal('elimination_pattern'),
            next_visit_target_date: getVal('next_visit_target_date'),
            anticipatory_guidance: getVal('anticipatory_guidance'),
            clinical_assessment: getVal('clinical_assessment'),
            treatment_plan: getVal('treatment_plan'),
            status: 'Completed',
            physical_exam: {
                general_appearance: getVal('pe_general_appearance') || null,
                head_fontanelles: getVal('pe_head_fontanelles') || null,
                eyes_red_reflex: getVal('pe_eyes_red_reflex') || null,
                ears_nose_throat: getVal('pe_ears_nose_throat') || null,
                teeth_and_gums: getVal('pe_teeth_and_gums') || null,
                cardiovascular: getVal('pe_cardiovascular') || null,
                respiratory_lungs: getVal('pe_respiratory_lungs') || null,
                abdomen_and_umbilicus: getVal('pe_abdomen_and_umbilicus') || null,
                genitourinary: getVal('pe_genitourinary') || null,
                musculoskeletal_hips: getVal('pe_musculoskeletal_hips') || null,
                spine_and_back: getVal('pe_spine_and_back') || null,
                skin_and_integument: getVal('pe_skin_and_integument') || null,
                neurological_reflexes: getVal('pe_neurological_reflexes') || null,
                exam_abnormal_notes: getVal('pe_exam_abnormal_notes') || null
            },
            screenings: {
                gross_motor_status: getVal('sc_gross_motor_status') || null,
                gross_motor_notes: getVal('sc_gross_motor_notes') || null,
                fine_motor_status: getVal('sc_fine_motor_status') || null,
                fine_motor_notes: getVal('sc_fine_motor_notes') || null,
                language_status: getVal('sc_language_status') || null,
                language_notes: getVal('sc_language_notes') || null,
                social_emotional_status: getVal('sc_social_emotional_status') || null,
                social_emotional_notes: getVal('sc_social_emotional_notes') || null,
                asq_developmental_result: getVal('sc_asq_developmental_result') || null,
                mchat_autism_result: getVal('sc_mchat_autism_result') || null,
                vision_screening_result: getVal('sc_vision_screening_result') || null,
                hearing_screening_result: getVal('sc_hearing_screening_result') || null,
                anemia_risk_level: getVal('sc_anemia_risk_level') || null,
                lead_risk_level: getVal('sc_lead_risk_level') || null,
                screening_recommendations: (() => {
                    const rawRecs = getVal('sc_screening_recommendations');
                    const milestoneCbs = document.querySelectorAll('#milestoneChecklistDomains .pediatrician-wellness-milestone-checkbox');
                    const milestoneMap = {};
                    milestoneCbs.forEach((cb) => {
                        const key = cb.dataset.milestoneKey;
                        if (key) {
                            milestoneMap[key] = cb.checked;
                        }
                    });
                    const bracketSelect = document.getElementById('milestoneBracketSelect');
                    const bundle = {
                        bracket: bracketSelect ? bracketSelect.value : 'auto',
                        milestones: milestoneMap,
                        text: rawRecs || null
                    };
                    return JSON.stringify(bundle);
                })()
            },
            immunization: {
                vaccine_name: getVal('im_vaccine_name') || null,
                dose_number: getVal('im_dose_number') || null,
                lot_number: getVal('im_lot_number') || null,
                expiration_date: getVal('im_expiration_date') || null,
                injection_site: getVal('im_injection_site') || null,
                administered_date: getVal('im_administered_date') || null,
                reaction_notes: getVal('im_reaction_notes') || null
            },
            vital_signs: {
                weight_kg: getVal('vt_weight_kg') || null,
                height_cm: getVal('vt_height_cm') || null,
                head_circumference_cm: getVal('vt_head_circumference_cm') || null,
                temperature_c: getVal('vt_temperature_c') || null,
                pulse_rate_bpm: getVal('vt_pulse_rate_bpm') || null,
                respiratory_rate_per_min: getVal('vt_respiratory_rate_per_min') || null,
                systolic_bp_mmhg: getVal('vt_systolic_bp_mmhg') || null,
                diastolic_bp_mmhg: getVal('vt_diastolic_bp_mmhg') || null,
                oxygen_saturation_pct: getVal('vt_oxygen_saturation_pct') || null,
                notes: getVal('vt_vital_notes') || null
            },
            prescriptions: getRxTable()?.getRows() || []
        };

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to save medical record.');
            }

            if (feedback) {
                feedback.textContent = '';
                feedback.className = 'pediatrician-wellness-feedback';
            }

            if (window.Alert && typeof window.Alert.toastSuccess === 'function') {
                window.Alert.toastSuccess('Medical record updated successfully.');
            } else if (window.Swal) {
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Medical record updated successfully.',
                    showConfirmButton: false,
                    timer: 2500
                });
            }

            if (activePatientData?.patient_id) {
                await handleViewRecord(activePatientData.patient_id, false);
            }

            setWellnessEditMode(false);
            window.DrawerStateManager?.completeSubmit('patientRecordDrawer');

        } catch (err) {
            console.error('Medical record save error:', err);
            const msg = err instanceof Error ? err.message : 'Failed to save medical record.';
            if (feedback) {
                feedback.textContent = msg;
                feedback.className = 'pediatrician-wellness-feedback is-error';
            }
            if (window.Alert && typeof window.Alert.toastError === 'function') {
                window.Alert.toastError(msg);
            } else if (window.Swal) {
                window.Swal.fire({ icon: 'error', title: 'Save Failed', text: msg });
            }
        } finally {
            wellnessSaving = false;
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    async function handleViewRecord(patientId, shouldOpenDrawer = true, appointmentId = 0, restoreEditing = false) {
        if (!patientId) return;
        // Medical records are immutable once the appointment is done — edit mode disabled (restore: set true)
        const medrecEditAllowed = false;
        const requestSequence = ++recordLoadSequence;
        const previousState = window.DrawerStateManager?.getData('patientRecordDrawer');
        const keepEditing = medrecEditAllowed && (restoreEditing || (
            Number(previousState?.patientId) === Number(patientId)
            && Number(previousState?.appointmentId || 0) === Number(appointmentId || 0)
            && Boolean(previousState?.editing)
        ));

        window.DrawerStateManager?.setData('patientRecordDrawer', {
            patientId: Number(patientId),
            appointmentId: Number(appointmentId) || 0,
            editing: keepEditing
        });

        if (shouldOpenDrawer && typeof window.openDrawer === 'function') {
            window.openDrawer('patientRecordDrawer');
        }

        try {
            const params = new URLSearchParams({
                action: 'get_patient_record',
                patient_id: String(patientId)
            });
            if (Number(appointmentId) > 0) params.set('appointment_id', String(appointmentId));

            const res = await fetch(`${API_URL}?${params.toString()}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!res.ok) throw new Error(`HTTP Error ${res.status}`);
            const json = await res.json();
            if (!json.success || !json.data) throw new Error(json.error || 'Failed to fetch patient record.');
            if (requestSequence !== recordLoadSequence) return;

            const { patient, encounter } = json.data;
            currentEncounterData = encounter || {};
            activePatientData = patient;
            renderPatientIdCard(patient);
            populateWellnessDisplay(currentEncounterData);
            setWellnessEditMode(keepEditing);
            window.DrawerStateManager?.restoreFormState('patientRecordDrawer');
            setTimeout(() => {
                renderWhoGrowthChart('disp', currentGrowthMetricDisp, currentEncounterData);
            }, 60);
        } catch (err) {
            if (requestSequence !== recordLoadSequence) return;
            console.error('Failed to load patient medical record:', err);
            if (activePatientData?.selected_appointment_id) {
                const appointmentSelect = document.getElementById('medrecDrawerAppointmentSelect');
                if (appointmentSelect) appointmentSelect.value = String(activePatientData.selected_appointment_id);
            }
        }
    }

    document.getElementById('medrecDrawerAppointmentSelect')?.addEventListener('change', (event) => {
        if (isWellnessEditing() || !activePatientData?.patient_id) return;
        const appointmentId = Number(event.currentTarget.value);
        if (appointmentId > 0) {
            handleViewRecord(Number(activePatientData.patient_id), false, appointmentId);
        }
    });

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('#medrecWellnessEditBtn');
        if (editBtn) {
            if (isExportingRecord) return;

            setWellnessEditMode(!isWellnessEditing());
            return;
        }

        const cancelBtn = e.target.closest('#medrecWellnessCancelBtn');
        if (cancelBtn) {
            setWellnessEditMode(false);
            return;
        }

        const togglePrescriptions = e.target.closest('#wellness_has_prescriptions');
        if (togglePrescriptions) {
            const fields = document.getElementById('wellnessPrescriptionFields');
            const table = getRxTable();
            if (fields) fields.hidden = !togglePrescriptions.checked;
            if (togglePrescriptions.checked && table) {
                if (!table.hasRows()) {
                    table.addBlank();
                }
                requestAnimationFrame(() => {
                    table.refreshLayout();
                });
            }
            return;
        }

        const addRxBtn = e.target.closest('#wellnessAddPrescriptionButton');
        if (addRxBtn) {
            getRxTable()?.addBlank();
            return;
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.id === 'milestoneBracketSelect') {
            e.target.dataset.userChanged = 'true';
            renderMilestoneChecklist(currentEncounterData);
        }
    });

    document.addEventListener('input', (e) => {
        if (e.target.id === 'vt_weight_kg' || e.target.id === 'vt_height_cm' || e.target.id === 'vt_head_circumference_cm') {
            updateActiveWeightDisplay();
            renderWhoGrowthChart('form', currentGrowthMetricForm, currentEncounterData);
        }
    });

    const wellnessFormEl = document.getElementById('medrecWellnessForm');
    if (wellnessFormEl) {
        wellnessFormEl.addEventListener('submit', handleWellnessSubmit);
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.medrec-view-btn');
        if (!btn) return;
        const patientId = btn.dataset.patientId;
        if (patientId) {
            handleViewRecord(patientId);
        }
    });

    document.addEventListener('click', (e) => {
        const printButton = e.target.closest('#medrecPrintRecordBtn');
        if (!printButton) return;

        if (isWellnessEditing()) {
            if (window.Alert && typeof window.Alert.toastWarning === 'function') {
                window.Alert.toastWarning('Save or cancel your changes before printing the Patient Wellness Record.');
            }
            return;
        }

        const cleanupPrintMode = () => {
            document.body.classList.remove('pc-print-medrec');
            window.removeEventListener('afterprint', cleanupPrintMode);
        };

        document.body.classList.add('pc-print-medrec');
        window.addEventListener('afterprint', cleanupPrintMode);
        window.print();
    });

    if (window.DrawerStateManager) {
        const drawerId = 'patientRecordDrawer';
        const shouldRestore = window.DrawerStateManager.initialize(drawerId);
        const savedRecord = shouldRestore ? window.DrawerStateManager.getData(drawerId) : null;
        if (savedRecord?.patientId) {
            handleViewRecord(savedRecord.patientId, false, savedRecord.appointmentId || 0, Boolean(savedRecord.editing));
        }
    }

})();
