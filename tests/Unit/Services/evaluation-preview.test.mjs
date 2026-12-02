import assert from 'node:assert/strict';
import test from 'node:test';
import { evaluationModule } from '../../../resources/js/panel-evaluation.js';

test('the preview rounds midpoint averages up as the server does', () => {
    const evaluation = evaluationModule({});
    evaluation.scores = Array.from({ length: 200 }, (_, index) => index === 0 ? 3 : 0);

    assert.equal(evaluation.average, 0.02);
});

test('the preview ignores unanswered questions and includes a score of zero', () => {
    const evaluation = evaluationModule({});
    assert.equal(evaluation.average, null);

    evaluation.scores = { 1: null, 2: 0, 3: 10 };
    assert.equal(evaluation.average, 5);
    assert.equal(evaluation.band.key, 'critical');
});

test('the preview uses the same cutoffs as the stored classification', () => {
    const evaluation = evaluationModule({});
    const cases = [
        [5.99, 'critical'],
        [6, 'warning'],
        [7.99, 'warning'],
        [8, 'good'],
        [9, 'good'],
        [9.01, 'highlight'],
    ];

    for (const [average, band] of cases) {
        const whole = Math.floor(average);
        const upperScores = Math.round((average - whole) * 100);
        evaluation.scores = Array.from({ length: 100 }, (_, index) => index < upperScores ? whole + 1 : whole);

        assert.equal(evaluation.average, average);
        assert.equal(evaluation.band.key, band);
    }
});
