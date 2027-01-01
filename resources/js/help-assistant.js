import { closestTopics, matchingChoice, typedAmount } from './help-answers';

const MIN_AMOUNT = 500;
const MAX_AMOUNT = 200000;

/**
 * The help window: a room finder and ready-made answers. Typed questions are matched here and never sent.
 */
export default (url) => ({
    help: null,
    isLoading: false,
    hasFailed: false,
    messages: [],
    screen: 'start',
    step: 0,
    picks: [],
    selected: [],
    matches: [],
    past: [],
    typed: '',
    lastMessageId: 0,
    async open() {
        this.$refs.helpWindow.showModal();
        if (this.help === null && !this.isLoading) {
            await this.load();
        }
    },
    async load() {
        this.isLoading = true;
        this.hasFailed = false;
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                redirect: 'manual',
            });
            if (!response.ok) {
                throw new Error('The help window could not be loaded.');
            }
            this.help = await response.json();
            this.restart();
        } catch {
            this.hasFailed = true;
        } finally {
            this.isLoading = false;
        }
    },
    get currentStep() {
        return this.screen === 'step' ? this.help.steps[this.step] : null;
    },
    get choices() {
        if (this.help === null) {
            return [];
        }
        const { text, steps, questions } = this.help;

        switch (this.screen) {
            case 'step':
                return this.currentStep.options.map((option, index) => ({
                    label: option.label,
                    isSelected: this.selected.includes(index),
                    choose: () => (this.currentStep.isMultiple ? this.toggle(index) : this.pick(option)),
                }));
            case 'questions':
                return questions.filter((question) => question.isListed).map((question) => this.topicChoice(question));
            case 'matches':
                return this.matches.map((topic) => this.topicChoice(topic));
            case 'start':
                return [
                    ...(steps.length > 0 ? [{ label: text.find, choose: () => this.startFinder(text.find) }] : []),
                    { label: text.ask, choose: () => this.showQuestions(text.ask) },
                    { label: text.person, choose: () => this.showContact(text.person) },
                ];
            default:
                return [{ label: text.another, choose: () => this.showQuestions(text.another) }];
        }
    },
    get topics() {
        const { text, steps, questions, keywords } = this.help;

        return [
            ...questions,
            ...(steps.length > 0 ? [{ label: text.find, keywords: keywords.find, run: (said) => this.startFinder(said) }] : []),
            { label: text.person, keywords: keywords.person, run: (said) => this.showContact(said) },
        ];
    },
    topicChoice(topic) {
        return { label: topic.label, choose: () => this.openTopic(topic, topic.label) };
    },
    openTopic(topic, said) {
        if (topic.run) {
            topic.run(said);
        } else {
            this.say(said, { text: topic.answer, link: topic.link }, { screen: 'answer' });
        }
    },
    message(text, isMine = false, link = null) {
        this.lastMessageId += 1;

        return { id: this.lastMessageId, text, isMine, link };
    },
    /**
     * Adds what the person said and the answer, and remembers the earlier state for the Back button.
     */
    say(said, answer, changes = {}) {
        const { messages, screen, step, picks, selected, matches } = this;
        this.past = [...this.past, { messages, screen, step, picks, selected, matches }];
        Object.assign(this, changes, {
            messages: [...messages, this.message(said, true), this.message(answer.text, false, answer.link ?? null)],
        });
        this.$nextTick(() => this.showLatest());
    },
    showLatest() {
        const own = this.$refs.conversation.querySelectorAll('[data-own-message]');
        const latest = own[own.length - 1];
        this.$refs.conversation.scrollTop = latest ? latest.offsetTop - 12 : 0;
        if (document.activeElement !== this.$refs.question) {
            this.$refs.conversation.querySelector('[data-choice]')?.focus({ preventScroll: true });
        }
    },
    back() {
        Object.assign(this, this.past.at(-1), { past: this.past.slice(0, -1) });
        this.$nextTick(() => this.showLatest());
    },
    restart() {
        Object.assign(this, { screen: 'start', step: 0, picks: [], selected: [], matches: [], past: [], typed: '' });
        this.messages = [this.message(this.help.text.greeting)];
        this.$nextTick(() => this.showLatest());
    },
    showQuestions(said) {
        this.say(said, { text: this.help.text.questions }, { screen: 'questions' });
    },
    showContact(said) {
        const { text, urls } = this.help;
        this.say(said, { text: text.contactAnswer, link: { label: text.contact, url: urls.contact } }, { screen: 'answer' });
    },
    startFinder(said) {
        this.say(said, { text: this.help.steps[0].question }, { screen: 'step', step: 0, picks: [], selected: [] });
    },
    pick(option) {
        this.finishStep(option.label, [option]);
    },
    /**
     * Two choices for the same single filter, such as “Women only” and “Men only”, replace each other.
     */
    toggle(index) {
        const { options } = this.currentStep;
        const filter = Object.keys(options[index].query)[0];
        const canCombine = Array.isArray(options[index].query[filter]);
        this.selected = this.selected.includes(index)
            ? this.selected.filter((other) => other !== index)
            : [...this.selected.filter((other) => canCombine || !(filter in options[other].query)), index];
    },
    continueFinder() {
        const chosen = this.currentStep.options.filter((option, index) => this.selected.includes(index));
        this.finishStep(chosen.map((option) => option.label).join(', ') || this.help.text.skip, chosen);
    },
    finishStep(said, chosen) {
        const picks = [...this.picks, ...chosen.filter((option) => Object.keys(option.query).length > 0)];
        const nextStep = this.step + 1;

        if (nextStep < this.help.steps.length) {
            this.say(said, { text: this.help.steps[nextStep].question }, { step: nextStep, picks, selected: [] });

            return;
        }

        const { text } = this.help;
        this.say(said, {
            text: picks.length > 0 ? text.done.replace(':filters', () => picks.map((option) => option.label).join(', ')) : text.doneAll,
            link: { label: text.show, url: this.searchUrl(picks) },
        }, { screen: 'done', picks });
    },
    searchUrl(picks) {
        const address = new URL(this.help.urls.search);
        picks.forEach((option) => Object.entries(option.query).forEach(([filter, value]) => {
            if (Array.isArray(value)) {
                value.forEach((item) => address.searchParams.append(`${filter}[]`, item));
            } else {
                address.searchParams.set(filter, value);
            }
        }));

        return address.toString();
    },
    send() {
        const said = this.typed.trim();
        if (said === '' || this.help === null) {
            return;
        }
        this.typed = '';
        const { text } = this.help;

        if (this.screen === 'step') {
            const amount = this.currentStep.acceptsAmount ? typedAmount(said) : null;
            if (amount !== null) {
                this.sendAmount(said, amount);

                return;
            }
            const choice = matchingChoice(said, this.choices.map((option) => option.label));
            if (choice !== -1) {
                this.choices[choice].choose();

                return;
            }
        }

        const matches = closestTopics(said, this.topics);
        if (matches.length === 1) {
            this.openTopic(matches[0], said);
        } else if (matches.length > 1) {
            this.say(said, { text: text.closest }, { screen: 'matches', matches });
        } else if (this.screen === 'step') {
            this.say(said, { text: text.tap });
        } else {
            this.say(said, { text: text.unknown, link: { label: text.contact, url: this.help.urls.contact } }, { screen: 'questions' });
        }
    },
    sendAmount(said, amount) {
        const { text } = this.help;
        if (amount < MIN_AMOUNT || amount > MAX_AMOUNT) {
            this.say(said, { text: text.amount });

            return;
        }
        this.pick({ label: text.upTo.replace(':amount', amount.toLocaleString('en-US')), query: { max_rent: amount } });
    },
});
