/** The query rows on the API page: add, remove, and fill from a pasted link. */
export function setupApiForm() {
    const list = document.querySelector('#parameters');
    const template = document.querySelector('#parameter-template');
    const url = document.querySelector('#api-url');
    const found = document.querySelector('#url-found');
    let next = list.children.length;

    const field = (row, name) => row.querySelector(`[name$="[${name}]"]`);

    const add = (name = '', value = '') => {
        const holder = document.createElement('ul');
        holder.innerHTML = template.innerHTML.replaceAll('__i__', next++);
        const row = holder.firstElementChild;
        field(row, 'name').value = name;
        if (value) field(row, 'type').value = Number.isFinite(Number(value)) ? 'number' : 'text';
        row.dataset.type = field(row, 'type').value;
        list.append(row);
        return row;
    };

    document.querySelector('#add-parameter').addEventListener('click', () => field(add(), 'name').focus());

    list.addEventListener('change', (event) => {
        if (event.target.matches('[data-parameter-type]')) event.target.closest('li').dataset.type = event.target.value;
    });

    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-parameter-remove]');
        if (!remove) return;
        const row = remove.closest('li');
        const neighbour = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        (neighbour ? field(neighbour, 'name') : document.querySelector('#add-parameter')).focus();
    });

    const split = () => {
        const [address, query] = url.value.trim().split('#')[0].split('?');
        if (query === undefined) return;

        url.value = address;
        const known = new Set([...list.children].map((row) => field(row, 'name').value));
        const added = [];
        new URLSearchParams(query).forEach((value, name) => {
            if (!name || known.has(name)) return;
            known.add(name);
            add(name, value);
            added.push(name);
        });
        found.hidden = added.length === 0;
        found.textContent = `${added.length}টা query পাওয়া গেছে: ${added.join(', ')}। এবার নিচে প্রতিটার মানে লিখুন।`;
    };
    url.addEventListener('paste', () => setTimeout(split));
    url.addEventListener('change', split);
}
