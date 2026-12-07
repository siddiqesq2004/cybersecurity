# ZeroHunt

**Multi-Agent Retrieval-Augmented Threat Hunting Framework for Zero-Day Attack Detection Using LLMs**

ZeroHunt is a web application for security analysts. You give it security logs (network, endpoint, login and threat-intelligence records). A team of six AI agents then investigates them step by step and decides whether the activity is:

| Verdict | Meaning |
|---|---|
| **Novel** | Malicious behavior that matches nothing known, a possible **zero-day** attack |
| **Known** | A known attack technique or a case seen before |
| **Rejected** | A false alarm (normal activity that only looked suspicious) |
| **Uncertain** | The agents disagree, so a human analyst decides |

Every finished investigation is saved back into memory, so the system gets better with each case without retraining the LLM.

It also includes a **Privacy scanner** that finds personal data (email, phone, card, Aadhaar, PAN and more) in text or in an uploaded image (OCR), and checks an email address against a breach list.

---

## 1. What you need

| Software | Why | Required? |
|---|---|---|
| [XAMPP](https://www.apachefriends.org/) (PHP 8.1+ with MySQL/MariaDB) | Runs the website and the database | **Yes** |
| [Ollama](https://ollama.com/download) | Runs the LLM locally on your laptop | Optional, recommended |
| Internet connection | Only for the image OCR library (tesseract.js) and for downloading models | Optional |

> **Without Ollama the app still works fully.** A built-in rule-based reasoner answers each agent step instead of the LLM, so the demo never breaks. The top bar shows which engine is running.

---

## 2. Install and run (Windows + XAMPP)

### Step 1: Get the code

Either download the ZIP from GitHub (**Code → Download ZIP**) and extract it, or clone it:

```powershell
git clone https://github.com/siddiqesq2004/cybersecurity.git C:\xampp\htdocs\cybersecurity
```

The folder must end up at **`C:\xampp\htdocs\cybersecurity`** (the folder that contains `index.php`).

### Step 2: Start Apache and MySQL

Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.

### Step 3: Open the app

Go to **http://localhost/cybersecurity** in your browser.

The database (`zerohunt`) and all demo data are **created automatically** on the first visit. You do not need to import any SQL file.

### Step 4: Sign in

| Username | Password |
|---|---|
| `analyst` | `analyst123` |

That's it. The app is running.

---

## 3. Optional: connect a real LLM (Ollama)

1. Install Ollama from https://ollama.com/download and open it once.
2. Download the two models (about 2.3 GB in total, one time only):

```powershell
ollama pull llama3.2:3b
```

```powershell
ollama pull nomic-embed-text
```

3. Open **System status** in the app. Ollama, the LLM model and the embedding model should now show as ready, and the top bar shows `llama3.2:3b via Ollama`.
4. Click **Ask the LLM** on that page to test it.

Now every agent step sends a real prompt to the LLM. Click **View prompt sent to the LLM** under any step to show the exact prompt.

> On a laptop without a GPU each step can take 10 to 60 seconds. If that is too slow for the review, close Ollama and the app switches back to the built-in reasoner instantly.

To use a different model, change `LLM_MODEL` in [`config.php`](config.php) (for example `llama3.1:8b`, `mistral`, `qwen2.5:3b`) and pull it with `ollama pull <name>`.

---

## 4. Demo script for the project review

Before presenting, open **System status → Reset demo data**. This wipes old test runs so the demo starts clean. You will be signed out; sign in again.

Run the samples **in this order**, because later cases learn from earlier ones:

| # | Go to **New investigation** and pick | Expected verdict | What to point out |
|---|---|---|---|
| 1 | **Finance workstation: signed updater loads unknown module** | **Novel** | No threat-intel match, high novelty: a zero-day. Open each agent step and show the evidence chips (EV-…). |
| 2 | **Second finance workstation, same behavior** | **Known** | Step 3 (retrieval) finds case #1 in memory. **The system learned** from the last investigation. |
| 3 | **Nightly backup job reads file servers** | **Rejected** | Memory holds a similar false alarm, so it is suppressed. Show step 5 (adversarial challenge). |
| 4 | **VPN portal credential stuffing** | **Known** | Matches MITRE ATT&CK techniques from the knowledge base. |
| 5 | **Developer laptop runs PowerShell download cradle** | **Uncertain** | Agents disagree. Go to **Contradictions** and resolve it as an analyst. |

Then show the learning pages:

- **Investigation memory**: every verdict (validated, rejected, conflicting) is stored.
- **Novelty trajectories**: FIN-WS-114 drifts slowly upward and then crosses the novelty line.
- **Contradictions**: agent votes and the analyst's final decision.
- **Knowledge base**: type a behavior (e.g. `dll side loading lsass`) and show retrieval ranking.
- **Evidence fusion**: logs from different sources merged into one timeline and linked.

Finally the **Privacy scanner**:

1. **Text**: paste text with an email, phone and card number. They are found and masked, with a risk score.
2. **Image**: upload [`data/samples/personal_information_form.png`](data/samples/personal_information_form.png). OCR reads it and finds the personal data.
3. **Breach check**: try `john.doe@example.com` (found in 2 fictional breaches).

**[`docs/ZeroHunt-User-Guide.pdf`](docs/ZeroHunt-User-Guide.pdf)** explains every section of the app with screenshots, how it works and what to say. A shorter presentation script is in [`docs/DEMO-GUIDE.md`](docs/DEMO-GUIDE.md), and viva questions and answers are in [`docs/Project-Viva-QA.pdf`](docs/Project-Viva-QA.pdf).

### Using your own logs

On **New investigation** you can upload your own CSV. It needs these columns:

```
timestamp,source,host,user,event,detail
```

`source` is one of `network`, `endpoint`, `process`, `auth`, `threat_intel`. Max 200 rows. Use the files in `data/samples/` as templates.

---

## 5. How it works (short)

```
Logs (CSV) ──► Evidence fusion ──► 6 agents ──► Verdict ──► Memory, novelty history, knowledge weights
                                      ▲                              │
                                      └────── retrieval (RAG) ◄──────┘
```

| Step | Agent | What it does |
|---|---|---|
| 1 | Evidence interpretation | Reads each event and tags suspicious indicators |
| 2 | Behavioral correlation | Links events by host, user and time into one behavior chain |
| 3 | Contextual retrieval (RAG) | Vector search over MITRE ATT&CK and past investigations |
| 4 | Threat hypothesis (ECTHA) | Builds an evidence-backed attack hypothesis |
| 5 | Adversarial challenge | Tries to prove the hypothesis wrong with benign explanations |
| 6 | Verification and zero-day assessment | Scores confidence and novelty, gives the verdict |

After the verdict:

- **IEM** (Investigation Evolution Memory) stores the case, including false alarms.
- **BNT** (Behavioral Novelty Trajectories) tracks novelty per host or account across cases.
- **CGIR** (Contradiction-Guided Investigation Refinement) sends disagreements to an analyst.
- **Adaptive retrieval** raises or lowers knowledge-base weights based on what proved useful.

**The LLM is not trained by us.** We use a pre-trained open model (Llama 3.2 3B from Meta, downloaded through Ollama) and give it knowledge through RAG. Embeddings come from `nomic-embed-text`; without Ollama, a 512-dimension hashed keyword vector is used instead.

---

## 6. Project structure

```
cybersecurity/
├── index.php              Sign in
├── dashboard.php          Overview: stats, recent cases, alerts
├── new.php                Start an investigation (sample or CSV upload)
├── investigation.php      Live agent run (6 steps)
├── investigations.php     All investigations
├── evidence.php           Evidence fusion timeline
├── memory.php             Investigation memory (IEM)
├── trajectories.php       Novelty trajectories (BNT)
├── contradictions.php     Contradiction review (CGIR)
├── knowledge.php          Knowledge base and retrieval demo
├── privacy.php            Privacy scanner (text, image OCR, breach check)
├── system.php             Engine status, LLM test, reset
├── config.php             Database and Ollama settings
├── api/                   AJAX endpoints (agent step, PII scan, breach check, LLM test)
├── includes/              PHP logic: agents, RAG, LLM client, fusion, PII, layout
├── database/schema.sql    Table definitions (applied automatically)
├── data/samples/          5 demo log files + OCR test image
├── data/knowledge/        MITRE ATT&CK techniques for the knowledge base
├── data/breaches.json     Fictional breach list for the breach check
├── assets/                CSS, JavaScript, fonts, icon
└── docs/                  User guide (PDF), demo guide, viva Q&A, screenshots
```

---

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| **"Cannot connect to MySQL"** page | MySQL is not running. Start it in the XAMPP Control Panel. |
| MySQL will not start (port 3306 busy) | Another MySQL is running. Stop it, or change the port in XAMPP and set `DB_PORT` in `config.php`. |
| MySQL `root` has a password | Put it in `DB_PASS` in `config.php`. |
| Page shows PHP source code or 404 | The folder is not inside `C:\xampp\htdocs`, or Apache is not running. |
| Apache will not start (port 80 busy) | Skype/IIS uses port 80. Change Apache to port 8080 and open `http://localhost:8080/cybersecurity`. |
| Top bar says "Built-in reasoner" although Ollama is installed | Open the Ollama app, then check `ollama list` shows `llama3.2:3b`. Refresh **System status**. |
| Agent steps are very slow | The LLM runs on CPU. Use a smaller model or close Ollama for the built-in reasoner. |
| Image scan does nothing | OCR loads tesseract.js from the internet the first time. Check the connection. |
| Want a fresh start | **System status → Reset demo data** |

**Without XAMPP's Apache** (PHP only), you can also run the built-in PHP server from the project folder, with MySQL still running:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080
```

Then open http://127.0.0.1:8080.

---

## 8. Data sources

- **Sample logs** are written in the style of public research datasets (CICIDS2017, LANL authentication logs) and kept small so every step can be explained live. All hosts, users, IPs and domains are fictional.
- **Knowledge base**: technique descriptions based on [MITRE ATT&CK](https://attack.mitre.org/).
- **Breach list** and **personal information form** are fictional and made only for the demo.

## 9. Credits

- Fonts: IBM Plex Sans and IBM Plex Mono (SIL Open Font License, see `assets/fonts/OFL.txt`)
- OCR: [tesseract.js](https://github.com/naptha/tesseract.js) (Apache 2.0)
- LLM runtime: [Ollama](https://ollama.com); model: Llama 3.2 by Meta
- Threat knowledge: MITRE ATT&CK®
