<script setup>
import { ref } from 'vue';
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Temporal } from 'temporal-polyfill';
import { useIntervalFn, useTemporalNow } from '@vueuse/core';
import { dashboard } from '@/routes';
import {
  Card,
  CardTitle,
  CardHeader,
  CardContent,
  CardFooter
} from '@/components/ui/card';

const props = defineProps({
  league: Object,
  user: Object,
  totalGamesWeek: Number,
  lastGameOfWeek: Object,
  firstGameOfWeek: Object,
  leagueCanShowGames: Boolean,
  weeksGames: Array,
  currentWeek: Number
})

setLayoutProps({
  breadcrumbs: [
    {
      title: 'Dashboard',
      href: dashboard(),
    },
    {
      title: props.league.name,
    },
  ],
})

function formattedDate(date) {
  // 1. Guard clause for null, undefined, or empty string
  const rawDate = date;
  if (!rawDate) return '';

  // 2. Safely normalize MySQL ("2026-11-24 13:48:00") OR Laravel ISO ("...000Z") strings
  let isoString = rawDate.replace(' ', 'T');
  if (!isoString.endsWith('Z') && !isoString.includes('+')) {
    isoString += 'Z';
  }

  // 3. Parse and format with Temporal
  const instant = Temporal.Instant.from(isoString);
  const localTimeZone = Temporal.Now.timeZoneId();

  return instant
    .toZonedDateTimeISO(localTimeZone)
    .toLocaleString('en-US', {
      dateStyle: 'medium',
      timeStyle: 'short'
    });
}
</script>

<template>

  <Head :title="`Leagues - ${league.name}`" />
  <div class="p-3">

    <div class="mb-4">
      <h1 class="text-2xl font-bold">{{ league.name }}</h1>
      <p v-if="league.motto" class="text-sm">{{ league.motto }}</p>
    </div>
    <div class="grid grid-cols-2 gap-2 justify-items-center">
      <Card class="hover:shadow-sm">
        <CardHeader class="py-0 border-b">
          <CardTitle class="text-xl">
            League Info
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-2 gap-2">
            <dl>
              <dt class="mb-1">Type:</dt>
              <dd class="mb-3">{{ league.league_type }}
                {{ league.league_type_id == 3 ? 'weighted' : (league.league_type_id == 2 ? 'elimination' : 'standard')
                }}
              </dd>
              <dt class="mb-1">Members:</dt>
              <dd class="mb-3">{{ league.users.length }}</dd>
            </dl>
            <dl>
              <dt class="mb-1">Users With Picks:</dt>
              <dd class="mb-3">5</dd>
              <dt class="mb-1">Last Week Winner:</dt>
              <dd class="mb-3">coolrod23</dd>
            </dl>
          </div>
        </CardContent>
      </Card>
      <Card class="hover:shadow-sm">
        <CardHeader class="py-0 border-b">
          <CardTitle class="text-xl">
            Week Info
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-2 gap-2">
            <dl>
              <dt class="mb-1">Current Week:</dt>
              <dd class="mb-3">{{ currentWeek }}</dd>
              <dt class="mb-1">Number of Games:</dt>
              <dd class="mb-3">{{ totalGamesWeek }}</dd>
            </dl>
            <dl>
              <dt class="mb-1">First Game:</dt>
              <dd class="mb-3">
                <time :datetime="firstGameOfWeek?.game_time">
                  {{ formattedDate(firstGameOfWeek?.game_time) }}
                </time>
              </dd>
              <dt class="mb-1">Last Game:</dt>
              <dd class="mb-3">
                <time :datetime="lastGameOfWeek?.game_time">
                  {{ formattedDate(lastGameOfWeek?.game_time) }}
                </time>
              </dd>
            </dl>
          </div>
        </CardContent>
      </Card>
    </div>

    <div class="rounded-lg shadow p-6 mt-6">
      <h2 class="text-xl font-bold mb-4">Leaderboard</h2>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Rank
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                User
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Wins
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Losses
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Total Correct
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Weighted Score
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Win %
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="(userStats, index) in usersWithStats" :key="userStats.id">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ index + 1 }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ userStats.name }}</div>
                <div class="text-sm text-gray-500">{{ userStats.email }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ userStats.wins }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ userStats.losses }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ userStats.totalCorrect }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ formatNumber(userStats.weightedScore) }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ formatPercentage(userStats.winPercentage) }}
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="totalGamesWeek > 0" class="mt-6">
      <p>Link will be here </p>
      <!-- <Link :href="route('league.week', [league.id, 'current'])"
                    class="inline-block bg-blue-500 text-white px-6 py-2 rounded hover:bg-blue-600">
                    View Weekly Picks
                </Link> -->
    </div>
  </div>
</template>