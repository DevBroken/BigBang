/**
 * Dev - Mini jQuery Framework
 * Lightweight DOM manipulation, events, and AJAX library
 * @version 2.0.0 (ES Module)
 */

export default function() {
    return $;
}

/**
 * DevCollection - Wrapper around DOM nodes
 */
class DevCollection {
    constructor(nodes) {
        this.nodes = [];
        this.length = 0;

        if (nodes) {
            if (nodes instanceof NodeList || Array.isArray(nodes)) {
                this.nodes = Array.from(nodes).filter(Boolean);
            } else if (nodes instanceof HTMLElement || nodes instanceof Node) {
                this.nodes = [nodes];
            } else if (typeof nodes === 'string') {
                this.nodes = Array.from(document.querySelectorAll(nodes));
            }
            this.length = this.nodes.length;
        }
    }

    [Symbol.iterator]() {
        let index = 0;
        const nodes = this.nodes;
        return {
            next() {
                if (index < nodes.length) {
                    return { value: nodes[index++], done: false };
                }
                return { done: true };
            }
        };
    }

    each(fn) {
        this.nodes.forEach((node, i) => fn.call(node, i, node));
        return this;
    }

    get(index) {
        return this.nodes[index] || null;
    }

    first() {
        return this.nodes[0] ? $(this.nodes[0]) : $();
    }

    last() {
        return this.nodes[this.length - 1] ? $(this.nodes[this.length - 1]) : $();
    }

    eq(index) {
        if (index < 0) index = this.length + index;
        return this.nodes[index] ? $(this.nodes[index]) : $();
    }

    find(selector) {
        const found = [];
        this.nodes.forEach(node => {
            node.querySelectorAll(selector).forEach(el => found.push(el));
        });
        return $(found);
    }

    parent() {
        const parents = this.nodes.map(n => n.parentElement).filter(Boolean);
        return $([...new Set(parents)]);
    }

    closest(selector) {
        const results = [];
        this.nodes.forEach(node => {
            const el = node.closest(selector);
            if (el) results.push(el);
        });
        return $(results);
    }

    children() {
        const childs = [];
        this.nodes.forEach(node => {
            Array.from(node.children).forEach(c => childs.push(c));
        });
        return $(childs);
    }

    siblings() {
        const result = [];
        this.nodes.forEach(node => {
            if (node.parentElement) {
                Array.from(node.parentElement.children).forEach(sib => {
                    if (sib !== node) result.push(sib);
                });
            }
        });
        return $([...new Set(result)]);
    }

    html(value) {
        if (value === undefined) {
            return this.nodes[0] ? this.nodes[0].innerHTML : '';
        }
        this.nodes.forEach(node => { node.innerHTML = value; });
        return this;
    }

    text(value) {
        if (value === undefined) {
            return this.nodes[0] ? this.nodes[0].textContent : '';
        }
        this.nodes.forEach(node => { node.textContent = value; });
        return this;
    }

    val(value) {
        if (value === undefined) {
            const node = this.nodes[0];
            if (!node) return '';
            if (node.type === 'checkbox') return node.checked;
            if (node.type === 'radio') return node.checked ? node.value : '';
            return node.value || '';
        }
        this.nodes.forEach(node => {
            if (node.type === 'checkbox') {
                node.checked = !!value;
            } else {
                node.value = value;
            }
        });
        return this;
    }

    attr(name, value) {
        if (value === undefined) {
            return this.nodes[0] ? this.nodes[0].getAttribute(name) : null;
        }
        this.nodes.forEach(node => node.setAttribute(name, value));
        return this;
    }

    removeAttr(name) {
        this.nodes.forEach(node => node.removeAttribute(name));
        return this;
    }

    data(key, value) {
        if (value === undefined) {
            const node = this.nodes[0];
            if (!node) return undefined;
            const dataKey = 'data-' + key.replace(/([A-Z])/g, '-$1').toLowerCase();
            return node.getAttribute(dataKey);
        }
        const dataKey = 'data-' + key.replace(/([A-Z])/g, '-$1').toLowerCase();
        this.nodes.forEach(node => node.setAttribute(dataKey, value));
        return this;
    }

    addClass(name) {
        const classes = name.split(/\s+/).filter(Boolean);
        this.nodes.forEach(node => {
            classes.forEach(c => node.classList.add(c));
        });
        return this;
    }

    removeClass(name) {
        if (name === undefined) {
            this.nodes.forEach(node => { node.className = ''; });
            return this;
        }
        const classes = name.split(/\s+/).filter(Boolean);
        this.nodes.forEach(node => {
            classes.forEach(c => node.classList.remove(c));
        });
        return this;
    }

    toggleClass(name) {
        const classes = name.split(/\s+/).filter(Boolean);
        this.nodes.forEach(node => {
            classes.forEach(c => node.classList.toggle(c));
        });
        return this;
    }

    hasClass(name) {
        if (this.length === 0) return false;
        return this.nodes[0].classList.contains(name);
    }

    prop(name, value) {
        if (value === undefined) {
            return this.nodes[0] ? this.nodes[0][name] : undefined;
        }
        this.nodes.forEach(node => { node[name] = value; });
        return this;
    }

    css(prop, value) {
        if (value === undefined && typeof prop === 'string') {
            if (this.length === 0) return '';
            return getComputedStyle(this.nodes[0])[prop];
        }
        if (typeof prop === 'object') {
            this.nodes.forEach(node => {
                Object.keys(prop).forEach(key => {
                    node.style[key] = prop[key];
                });
            });
            return this;
        }
        this.nodes.forEach(node => { node.style[prop] = value; });
        return this;
    }

    show() {
        this.nodes.forEach(node => { node.style.display = ''; });
        return this;
    }

    hide() {
        this.nodes.forEach(node => { node.style.display = 'none'; });
        return this;
    }

    toggle() {
        this.nodes.forEach(node => {
            const isHidden = getComputedStyle(node).display === 'none';
            node.style.display = isHidden ? '' : 'none';
        });
        return this;
    }

    append(content) {
        return this.insertContent(content, 'append');
    }

    prepend(content) {
        return this.insertContent(content, 'prepend');
    }

    before(content) {
        return this.insertContent(content, 'before');
    }

    after(content) {
        return this.insertContent(content, 'after');
    }

    insertContent(content, position) {
        const temp = document.createElement('div');
        if (typeof content === 'string') {
            temp.innerHTML = content;
        } else if (content instanceof HTMLElement) {
            this.nodes.forEach(node => {
                const clone = content.cloneNode(true);
                this.insertAtPosition(node, clone, position);
            });
            return this;
        } else if (content instanceof DevCollection) {
            this.nodes.forEach(node => {
                content.nodes.forEach(el => {
                    const clone = el.cloneNode(true);
                    this.insertAtPosition(node, clone, position);
                });
            });
            return this;
        }

        const children = Array.from(temp.childNodes);
        this.nodes.forEach(node => {
            children.forEach(child => {
                const clone = child.cloneNode(true);
                this.insertAtPosition(node, clone, position);
            });
        });
        return this;
    }

    insertAtPosition(node, content, position) {
        switch (position) {
            case 'append':
                node.appendChild(content);
                break;
            case 'prepend':
                node.insertBefore(content, node.firstChild);
                break;
            case 'before':
                node.parentNode.insertBefore(content, node);
                break;
            case 'after':
                node.parentNode.insertBefore(content, node.nextSibling);
                break;
        }
    }

    remove() {
        this.nodes.forEach(node => {
            if (node.parentNode) node.parentNode.removeChild(node);
        });
        this.nodes = [];
        this.length = 0;
        return this;
    }

    empty() {
        this.nodes.forEach(node => { node.innerHTML = ''; });
        return this;
    }

    on(event, selector, handler) {
        if (typeof selector === 'function') {
            handler = selector;
            selector = null;
        }
        this.nodes.forEach(node => {
            if (selector) {
                node.addEventListener(event, function(e) {
                    const target = e.target.closest(selector);
                    if (target && node.contains(target)) {
                        handler.call(target, e);
                    }
                });
            } else {
                node.addEventListener(event, handler);
            }
        });
        return this;
    }

    off(event, handler) {
        this.nodes.forEach(node => {
            node.removeEventListener(event, handler);
        });
        return this;
    }

    click(fn) {
        if (!fn) {
            this.nodes.forEach(node => node.click());
            return this;
        }
        return this.on('click', fn);
    }

    input(fn) {
        return this.on('input', fn);
    }

    change(fn) {
        return this.on('change', fn);
    }

    submit(fn) {
        return this.on('submit', fn);
    }

    focus(fn) {
        if (!fn) {
            if (this.nodes[0]) this.nodes[0].focus();
            return this;
        }
        return this.on('focus', fn);
    }

    blur(fn) {
        if (!fn) {
            if (this.nodes[0]) this.nodes[0].blur();
            return this;
        }
        return this.on('blur', fn);
    }

    serialize() {
        if (this.length === 0) return '';
        const form = this.nodes[0];
        if (form.tagName !== 'FORM') return '';
        const data = new FormData(form);
        const params = new URLSearchParams();
        data.forEach((value, key) => {
            params.append(key, value);
        });
        return params.toString();
    }
}

/**
 * Main $ function
 */
function $(selector, props) {
    if (typeof selector === 'function') {
        return ready(selector);
    }
    if (selector instanceof DevCollection) {
        return selector;
    }
    if (selector instanceof HTMLElement || selector instanceof Node) {
        return new DevCollection([selector]);
    }
    if (selector instanceof NodeList || Array.isArray(selector)) {
        return new DevCollection(selector);
    }
    if (typeof selector === 'string') {
        if (selector.charAt(0) === '<' && selector.charAt(selector.length - 1) === '>') {
            const temp = document.createElement('div');
            temp.innerHTML = selector;
            const collection = new DevCollection(temp.childNodes);
            if (props && typeof props === 'object') {
                applyProps(collection, props);
            }
            return collection;
        }
        const root = props && props.context
            ? (props.context instanceof DevCollection ? props.context.nodes[0] : props.context)
            : document;
        return new DevCollection(root.querySelectorAll(selector));
    }
    return new DevCollection();
}

/**
 * Apply props to a DevCollection
 */
function applyProps(collection, props) {
    if (props.type) collection.attr('type', props.type);
    if (props.addClass) collection.addClass(props.addClass);
    if (props.removeClass) collection.removeClass(props.removeClass);
    if (props.html !== undefined) collection.html(props.html);
    if (props.text !== undefined) collection.text(props.text);
    if (props.val !== undefined) collection.val(props.val);
    if (props.attr) {
        Object.keys(props.attr).forEach(key => {
            const val = props.attr[key];
            const attrName = key.replace(/([A-Z])/g, '-$1').toLowerCase();
            collection.attr(attrName, val);
        });
    }
    if (props.data) {
        Object.keys(props.data).forEach(key => {
            collection.data(key, props.data[key]);
        });
    }
    if (props.css) {
        collection.css(props.css);
    }
    if (props.on) {
        Object.keys(props.on).forEach(event => {
            collection.on(event, props.on[event]);
        });
    }
    if (props.click) collection.click(props.click);
    if (props.input) collection.input(props.input);
    if (props.change) collection.change(props.change);
    if (props.parent) {
        const $parent = props.parent instanceof DevCollection ? props.parent : $(props.parent);
        $parent.append(collection);
    }
    if (props.children) {
        props.children.forEach(child => {
            collection.append(child);
        });
    }
    return collection;
}

/**
 * DOM Ready
 */
function ready(fn) {
    if (document.readyState !== 'loading') {
        fn();
    } else {
        document.addEventListener('DOMContentLoaded', fn);
    }
}

/**
 * AJAX
 */
function ajax(options) {
    const config = Object.assign({
        method: 'GET',
        url: '',
        data: null,
        headers: {},
        success: function() {},
        error: function() {},
        complete: function() {}
    }, options);

    const xhr = new XMLHttpRequest();
    const method = config.method.toUpperCase();

    let resolvePromise = null;
    let rejectPromise = null;
    const promise = new Promise(function (resolve, reject) {
        resolvePromise = resolve;
        rejectPromise = reject;
    });

    let url = config.url;
    let body = null;

    if (config.data) {
        if (method === 'GET') {
            const params = typeof config.data === 'string' ? config.data : new URLSearchParams(config.data).toString();
            url += (url.includes('?') ? '&' : '?') + params;
        } else {
            if (typeof config.data === 'object' && !(config.data instanceof FormData)) {
                body = JSON.stringify(config.data);
                config.headers['Content-Type'] = 'application/json';
            } else {
                body = config.data;
            }
        }
    }

    xhr.open(method, url, true);

    Object.keys(config.headers).forEach(key => {
        xhr.setRequestHeader(key, config.headers[key]);
    });

    xhr.onload = function() {
        let response = xhr.responseText;
        try { response = JSON.parse(response); } catch (e) {}

        if (xhr.status >= 200 && xhr.status < 300) {
            config.success(response, xhr.status, xhr);
            if (resolvePromise) resolvePromise(response);
        } else {
            config.error(xhr, xhr.status, xhr.statusText);
            if (rejectPromise) rejectPromise(xhr);
        }
        config.complete(xhr, xhr.status);
    };

    xhr.onerror = function() {
        config.error(xhr, xhr.status, xhr.statusText);
        config.complete(xhr, xhr.status);
        if (rejectPromise) rejectPromise(xhr);
    };

    // jQuery-like deferred helpers
    xhr.done = function (cb) { promise.then(cb); return xhr; };
    xhr.fail = function (cb) { promise.catch(cb); return xhr; };
    xhr.always = function (cb) { promise.finally(cb); return xhr; };
    xhr.then = promise.then.bind(promise);
    xhr.catch = promise.catch.bind(promise);
    xhr.finally = promise.finally.bind(promise);

    xhr.send(body);
    return xhr;
}

$.get = function(url, success) {
    return ajax({ url: url, method: 'GET', success: success });
};

$.post = function(url, data, success) {
    if (typeof data === 'function') {
        success = data;
        data = null;
    }
    return ajax({ url: url, method: 'POST', data: data, success: success });
};

$.ajax = ajax;

$.form = function (data) {
    const fd = new FormData();
    if (data && typeof data === 'object') {
        Object.keys(data).forEach(key => fd.append(key, data[key]));
    }
    return fd;
};

/**
 * Utility functions
 */
$.each = function(obj, fn) {
    if (Array.isArray(obj)) {
        obj.forEach((val, i) => fn(i, val));
    } else if (typeof obj === 'object' && obj !== null) {
        Object.keys(obj).forEach(key => fn(key, obj[key]));
    }
    return obj;
};

$.extend = function(target, source) {
    if (!source) return target;
    Object.keys(source).forEach(key => {
        target[key] = source[key];
    });
    return target;
};

$.inArray = function(val, arr) {
    return arr.indexOf(val);
};

$.isFunction = function(fn) {
    return typeof fn === 'function';
};

$.isPlainObject = function(obj) {
    return obj !== null && typeof obj === 'object' && obj.constructor === Object;
};
$.ready = ready;

$.fn = DevCollection.prototype;

export { $ };

try {
    const theme = localStorage.getItem('bigbang-theme');
    if(theme) {
        document.documentElement.setAttribute('data-theme', theme);
    }
} catch(e) {
    console.log(e);
}