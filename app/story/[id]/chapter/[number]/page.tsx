"use client"

import { useState, useEffect } from "react"
import { supabase } from "@/lib/supabase"
import { useAuth } from "@/hooks/useAuth"
import Navbar from "@/components/layout/navbar"
import Link from "next/link"
import { useRouter } from "next/navigation"
import CommentSection from "@/components/comments/comment-section"

interface Story {
  id: string
  title: string
  author_id: string
  profiles: {
    username: string
    full_name: string | null
  }
}

interface Chapter {
  id: string
  title: string
  content: string
  chapter_number: number
  word_count: number
  story_id: string
}

export default function ChapterPage({ params }: { params: { id: string; number: string } }) {
  const [story, setStory] = useState<Story | null>(null)
  const [chapter, setChapter] = useState<Chapter | null>(null)
  const [allChapters, setAllChapters] = useState<{ chapter_number: number; title: string }[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState("")
  const { user } = useAuth()
  const router = useRouter()

  const chapterNumber = Number.parseInt(params.number)

  useEffect(() => {
    fetchChapterData()
    updateReadingProgress()
  }, [params.id, params.number])

  const fetchChapterData = async () => {
    try {
      // Fetch story info
      const { data: storyData, error: storyError } = await supabase
        .from("stories")
        .select(
          `
          id,
          title,
          author_id,
          profiles:author_id (
            username,
            full_name
          )
        `,
        )
        .eq("id", params.id)
        .single()

      if (storyError) throw storyError
      setStory(storyData)

      // Fetch current chapter
      const { data: chapterData, error: chapterError } = await supabase
        .from("chapters")
        .select("*")
        .eq("story_id", params.id)
        .eq("chapter_number", chapterNumber)
        .single()

      if (chapterError) throw chapterError
      setChapter(chapterData)

      // Fetch all chapters for navigation
      const { data: chaptersData, error: chaptersError } = await supabase
        .from("chapters")
        .select("chapter_number, title")
        .eq("story_id", params.id)
        .order("chapter_number")

      if (chaptersError) throw chaptersError
      setAllChapters(chaptersData || [])
    } catch (error: any) {
      setError(error.message)
    } finally {
      setLoading(false)
    }
  }

  const updateReadingProgress = async () => {
    if (!user) return

    try {
      await supabase
        .from("reading_progress")
        .upsert({
          user_id: user.id,
          story_id: params.id,
          chapter_id: chapter?.id,
          progress_percentage: Math.round((chapterNumber / allChapters.length) * 100),
          last_read_at: new Date().toISOString(),
        })
        .eq("user_id", user.id)
        .eq("story_id", params.id)
    } catch (error) {
      console.error("Error updating reading progress:", error)
    }
  }

  const navigateChapter = (direction: "prev" | "next") => {
    const currentIndex = allChapters.findIndex((ch) => ch.chapter_number === chapterNumber)
    const targetIndex = direction === "prev" ? currentIndex - 1 : currentIndex + 1

    if (targetIndex >= 0 && targetIndex < allChapters.length) {
      const targetChapter = allChapters[targetIndex]
      router.push(`/story/${params.id}/chapter/${targetChapter.chapter_number}`)
    }
  }

  // Keyboard navigation
  useEffect(() => {
    const handleKeyPress = (e: KeyboardEvent) => {
      if (e.key === "ArrowLeft") {
        navigateChapter("prev")
      } else if (e.key === "ArrowRight") {
        navigateChapter("next")
      }
    }

    window.addEventListener("keydown", handleKeyPress)
    return () => window.removeEventListener("keydown", handleKeyPress)
  }, [allChapters, chapterNumber])

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="animate-pulse">
            <div className="h-6 bg-gray-200 rounded w-1/4 mb-4"></div>
            <div className="h-8 bg-gray-200 rounded w-2/3 mb-8"></div>
            <div className="space-y-4">
              {[...Array(10)].map((_, i) => (
                <div key={i} className="h-4 bg-gray-200 rounded"></div>
              ))}
            </div>
          </div>
        </div>
      </div>
    )
  }

  if (error || !story || !chapter) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            {error || "Chapter not found"}
          </div>
        </div>
      </div>
    )
  }

  const currentIndex = allChapters.findIndex((ch) => ch.chapter_number === chapterNumber)
  const prevChapter = currentIndex > 0 ? allChapters[currentIndex - 1] : null
  const nextChapter = currentIndex < allChapters.length - 1 ? allChapters[currentIndex + 1] : null

  return (
    <div className="min-h-screen bg-white">
      <Navbar />

      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Chapter Header */}
        <div className="mb-8">
          <Link
            href={`/story/${story.id}`}
            className="text-blue-600 hover:text-blue-700 text-sm font-medium mb-2 block"
          >
            ← Back to {story.title}
          </Link>
          <h1 className="text-3xl font-bold text-gray-900 mb-2">
            Chapter {chapter.chapter_number}: {chapter.title}
          </h1>
          <p className="text-gray-600">
            by{" "}
            <Link href={`/profile/${story.profiles?.username}`} className="hover:text-blue-600 transition-colors">
              {story.profiles?.full_name || story.profiles?.username}
            </Link>{" "}
            • {chapter.word_count} words
          </p>
        </div>

        {/* Chapter Content */}
        <div className="prose prose-lg max-w-none mb-12">
          <div className="whitespace-pre-wrap leading-relaxed text-gray-900">{chapter.content}</div>
        </div>

        {/* Navigation */}
        <div className="border-t pt-8 mb-8">
          <div className="flex justify-between items-center">
            <div>
              {prevChapter ? (
                <Link
                  href={`/story/${story.id}/chapter/${prevChapter.chapter_number}`}
                  className="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors"
                >
                  <svg className="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                  </svg>
                  Previous Chapter
                </Link>
              ) : (
                <div></div>
              )}
            </div>

            <div className="text-center">
              <p className="text-sm text-gray-600">
                Chapter {chapterNumber} of {allChapters.length}
              </p>
              <p className="text-xs text-gray-500 mt-1">Use ← → arrow keys to navigate</p>
            </div>

            <div>
              {nextChapter ? (
                <Link
                  href={`/story/${story.id}/chapter/${nextChapter.chapter_number}`}
                  className="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors"
                >
                  Next Chapter
                  <svg className="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                  </svg>
                </Link>
              ) : (
                <div></div>
              )}
            </div>
          </div>
        </div>

        {/* Comment Section */}
        <CommentSection chapterId={chapter.id} title="Chapter Comments" />
      </div>
    </div>
  )
}
