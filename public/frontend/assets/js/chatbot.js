/* Website help chat. All text is added with textContent, never as HTML. */
(function () {
    var root = document.getElementById('pinder-chat');
    if (!root) return;

    var base = root.dataset.base;
    var toggle = root.querySelector('.pc-toggle');
    var panel = root.querySelector('.pc-panel');
    var log = root.querySelector('.pc-log');
    var started = false;
    var run = 0; // changes on "Start again", so late replies are ignored

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function add(node) {
        log.appendChild(node);
        // Keep the top of long replies in view
        log.scrollTop = node.offsetTop - log.offsetTop - 60;
        return node;
    }

    function say(text, kind) {
        return add(el('p', 'pc-msg' + (kind ? ' pc-' + kind : ''), text));
    }

    function link(url, text) {
        var a = el('a', '', text);
        a.href = url;
        return a;
    }

    function choices(list) {
        var box = el('div', 'pc-choices');
        list.forEach(function (choice) {
            var button = el('button', '', choice[0]);
            button.type = 'button';
            button.addEventListener('click', function () {
                box.remove();
                say(choice[0], 'me');
                choice[1]();
                if (!log.contains(document.activeElement)) log.focus();
            });
            box.appendChild(button);
        });
        return add(box);
    }

    function form(fields, submitText, onSubmit, noFocus) {
        var node = el('form', 'pc-form');
        fields.forEach(function (field) {
            var label = el('label', field.trap ? 'pc-trap' : '', field.label);
            var input = el(field.type === 'textarea' ? 'textarea' : 'input');
            if (field.type !== 'textarea') input.type = field.type || 'text';
            input.name = field.name;
            input.required = !field.trap;
            input.maxLength = field.max || 100;
            input.autocomplete = field.autocomplete || 'off';
            if (field.numeric) { input.inputMode = 'numeric'; input.pattern = '[0-9]{6}'; input.title = '6 digits'; }
            if (field.placeholder) input.placeholder = field.placeholder;
            if (field.trap) { input.tabIndex = -1; label.setAttribute('aria-hidden', 'true'); }
            label.appendChild(input);
            node.appendChild(label);
        });
        var button = el('button', '', submitText);
        button.type = 'submit';
        node.appendChild(button);
        node.addEventListener('submit', function (event) {
            event.preventDefault();
            var values = {};
            fields.forEach(function (field) { values[field.name] = node.elements[field.name].value.trim(); });
            button.disabled = true;
            onSubmit(values, function done() { node.remove(); }, function retry() { button.disabled = false; });
        });
        add(node);
        if (!noFocus) node.querySelector('input, textarea').focus({ preventScroll: true });
        return node;
    }

    function request(path, body) {
        var mine = run;
        var options = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
        if (body) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = csrf_token();
            options.body = JSON.stringify(body);
        }
        return fetch(base + path, options).catch(function () {
            throw new Error('We could not connect. Please check your internet and try again.');
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (mine !== run) return new Promise(function () {});
                if (response.ok) return data;
                if (response.status === 419) throw new Error('This page has been open for a while. Please refresh it and try again.');
                if (response.status === 429) throw new Error('Too many tries. Please wait a while and try again.');
                var first = data.errors && Object.keys(data.errors)[0];
                if (first) throw new Error(data.errors[first][0]);
                throw new Error(response.status < 500 && data.message ? data.message : 'Something went wrong. Please try again.');
            });
        });
    }

    function fail(error) { say(error.message, 'error'); }

    function failWithMenu(error) { fail(error); menu(); }

    function menu(text) {
        if (text) say(text);
        choices([['Track my order', orders], ['School uniforms', schools], ['Help and questions', help]]);
    }

    /* Orders */
    function orders() {
        request('/orders').then(function (data) {
            if (data.logged_in && data.orders.length) {
                say('Which order would you like to check?');
                choices(data.orders.map(function (order) {
                    return [order.number + ' (' + order.date + ')', function () { showOrder(order); }];
                }).concat([['A different order', orderForm]]));
            } else if (data.orders.length) {
                showOrder(data.orders[0], true);
            } else {
                orderForm();
            }
        }).catch(failWithMenu);
    }

    function orderForm() {
        say('Please enter your order number and the email or phone number used on the order. We will email you a code to keep your order private.');
        form([
            { name: 'order_number', label: 'Order number', placeholder: 'For example PSW-1234', max: 30 },
            { name: 'contact', label: 'Email or phone number', max: 255, autocomplete: 'email' }
        ], 'Email me a code', function (values, done, retry) {
            request('/orders/code', values).then(function (data) {
                done();
                say(values.order_number, 'me');
                say(data.message);
                codeForm();
            }).catch(function (error) { fail(error); retry(); });
        });
    }

    function codeForm() {
        var other;
        var node = form([
            { name: 'code', label: '6-digit code', max: 6, numeric: true, autocomplete: 'one-time-code' }
        ], 'Check code', function (values, done, retry) {
            request('/orders/verify', values).then(function (data) {
                done();
                other.remove();
                showOrder(data.orders[0]);
            }).catch(function (error) { fail(error); retry(); });
        });
        other = choices([
            ['Try again with a new code', function () { node.remove(); orderForm(); }],
            ['Send us a message', function () { node.remove(); contact(); }]
        ]);
    }

    function showOrder(order, offerOther) {
        var card = el('div', 'pc-card');
        card.appendChild(el('h4', '', 'Order ' + order.number));
        if (order.date) card.appendChild(el('p', '', 'Placed on ' + order.date));
        card.appendChild(el('p', '', 'Status: ' + order.status));
        if (order.message) card.appendChild(el('p', '', order.message));
        if (order.delivery) card.appendChild(el('p', '', order.delivery));
        order.tracking.forEach(function (item) {
            card.appendChild(el('p', '', item.courier + ' tracking number: ' + item.number));
        });
        var list = el('ul');
        order.items.forEach(function (item) {
            var details = [item.size && 'Size ' + item.size, item.colour, 'Qty ' + item.quantity, item.status];
            var row = el('li');
            row.appendChild(el('strong', '', item.title));
            row.appendChild(el('div', '', details.filter(Boolean).join(', ')));
            list.appendChild(row);
        });
        if (order.items.length) card.appendChild(list);
        add(card);
        var next = [['Ask about this order', contact], ['Main menu', function () { menu(); }]];
        if (offerOther) next.unshift(['Check another order', orderForm]);
        choices(next);
    }

    /* Uniforms */
    function schools() {
        say('What is the name of the school?');
        form([{ name: 'q', label: 'School name', max: 60 }], 'Search', function (values, done, retry) {
            request('/schools?q=' + encodeURIComponent(values.q)).then(function (data) {
                done();
                say(values.q, 'me');
                if (!data.schools.length) {
                    say('We could not find that school. Try a shorter part of the name.');
                    choices([['Search again', schools], ['Send us a message', contact], ['Main menu', function () { menu(); }]]);
                    return;
                }
                say('Please choose your school.');
                choices(data.schools.map(function (school) {
                    return [school.name, function () { uniforms(school.id, 1); }];
                }).concat([['Search again', schools]]));
            }).catch(function (error) { fail(error); retry(); });
        });
    }

    function uniforms(id, page) {
        request('/schools/' + id + '/uniforms?page=' + page).then(function (data) {
            if (!data.uniforms.length) {
                say('There are no uniforms online for ' + data.school + ' at the moment.');
            }
            var first;
            data.uniforms.forEach(function (item) {
                var card = el('div', 'pc-card');
                var title = el('h4');
                title.appendChild(link(item.url, item.title));
                card.appendChild(title);
                card.appendChild(el('p', '', item.price + (item.gender ? ', ' + item.gender : '')));
                if (item.sizes.length) card.appendChild(el('p', '', 'Sizes: ' + item.sizes.join(', ')));
                log.appendChild(card);
                first = first || card;
            });
            var next = [];
            if (data.more) next.push(['Show more', function () { uniforms(id, page + 1); }]);
            next.push(['Another school', schools], ['Send us a message', contact], ['Main menu', function () { menu(); }]);
            if (data.uniforms.length) {
                var all = el('p', 'pc-msg');
                all.appendChild(link(data.url, 'See everything for ' + data.school));
                log.appendChild(all);
            }
            choices(next);
            if (first) log.scrollTop = first.offsetTop - log.offsetTop - 60;
        }).catch(failWithMenu);
    }

    /* Help */
    function help() {
        request('/help').then(function (data) {
            say('Type your question below, or choose a topic.');
            ask(data.topics.map(function (topic) {
                return [topic.title, function () { showTopic(topic); }];
            }).concat([['Main menu', function () { menu(); }]]), true);
        }).catch(failWithMenu);
    }

    function helpMenu() {
        return [['All topics', help], ['Send us a message', contact], ['Main menu', function () { menu(); }]];
    }

    // Choices with a question box under them. Using one removes the other.
    function ask(list, focus) {
        var node;
        var box = choices(list.map(function (choice) {
            return [choice[0], function () { node.remove(); choice[1](); }];
        }));
        node = form([
            { name: 'question', label: 'Your question', placeholder: 'For example: How much is delivery?', max: 200 }
        ], 'Ask', function (values, done, retry) {
            request('/help', values).then(function (data) {
                done();
                box.remove();
                showResult(say(values.question, 'me'), data);
            }).catch(function (error) { fail(error); retry(); });
        }, !focus);
    }

    function showResult(question, data) {
        var next = data.suggestions.map(suggestion);
        if (data.uniforms) next.unshift(['School uniforms', schools]);
        if (data.orders || data.find_order) next.unshift(['Track my order', orders]);
        next = next.concat(helpMenu());

        if (data.answer) {
            answer(data.answer.text, data.answer, next);
        } else {
            say(data.find_order ? 'You can check your order with "Track my order" below.'
                : data.suggestions.length ? 'We are not sure about that one. Do any of these help? You can also send us a message.'
                : 'Sorry, we could not find an answer to that. Try other words, or send us a message and our team will help.');
            ask(next);
        }
        log.scrollTop = question.offsetTop - log.offsetTop - 16;
        log.focus({ preventScroll: true });
    }

    function suggestion(item) {
        return [item.title, function () { answer(item.text, item, helpMenu()); }];
    }

    // Shows a help text with its page link, then the next choices, keeping the start of the text in view
    function answer(text, page, next) {
        var message = el('p', 'pc-msg pc-text', text + '\n\n');
        message.appendChild(link(page.url, 'Open the ' + (page.topic || page.title) + ' page'));
        log.appendChild(message);
        ask(next);
        log.scrollTop = message.offsetTop - log.offsetTop - 60;
    }

    function showTopic(topic) {
        answer(topic.text || 'Please choose a topic.', topic, topic.sections.map(function (section) {
            return [section.title, function () {
                answer(section.text, topic, [['Back to ' + topic.title, function () { showTopic(topic); }]].concat(helpMenu()));
            }];
        }).concat(helpMenu()));
    }

    function contact() {
        say('Leave your details and our team will reply by email. If it is about an order, please include the order number.');
        form([
            { name: 'name', label: 'Name', autocomplete: 'name' },
            { name: 'email', label: 'Email', type: 'email', max: 200, autocomplete: 'email' },
            { name: 'phone', label: 'Phone number', type: 'tel', max: 30, autocomplete: 'tel' },
            { name: 'message', label: 'Message', type: 'textarea', max: 2000 },
            { name: 'website', label: 'Leave this empty', trap: true }
        ], 'Send message', function (values, done, retry) {
            request('/contact', values).then(function (data) {
                done();
                say(values.message, 'me');
                say(data.message);
                menu();
            }).catch(function (error) { fail(error); retry(); });
        });
    }

    function start() {
        run++;
        started = true;
        log.textContent = '';
        menu('Hello! How can we help you today?');
    }

    function open(show) {
        panel.hidden = !show;
        toggle.hidden = show;
        toggle.setAttribute('aria-expanded', String(show));
        if (show) {
            if (!started) start();
            log.focus({ preventScroll: true });
        } else {
            toggle.focus({ preventScroll: true });
        }
    }

    toggle.addEventListener('click', function () { open(true); });
    root.querySelector('.pc-close').addEventListener('click', function () { open(false); });
    root.querySelector('.pc-restart').addEventListener('click', function () { start(); log.focus({ preventScroll: true }); });
    panel.addEventListener('keydown', function (event) { if (event.key === 'Escape') open(false); });
})();
