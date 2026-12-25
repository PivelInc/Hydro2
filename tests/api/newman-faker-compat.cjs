const { createRequire } = require('node:module');

const collectionRequire = createRequire(require.resolve('postman-collection'));
const fakerPath = collectionRequire.resolve('@faker-js/faker/locale/en');
const { faker } = collectionRequire(fakerPath);
const legacyFaker = Object.assign({}, faker, {
    address: faker.location,
    name: faker.person,
    random: {
        arrayElement: faker.helpers.arrayElement.bind(faker.helpers),
        word: faker.word.sample.bind(faker.word),
        alphaNumeric: faker.string.alphanumeric.bind(faker.string),
    },
    datatype: Object.assign(Object.create(faker.datatype), {
        uuid: faker.string.uuid.bind(faker.string),
        number: faker.number.int.bind(faker.number),
    }),
});

// Postman Collection 4.x expects Faker's older CommonJS API.
collectionRequire.cache[fakerPath].exports = legacyFaker;
