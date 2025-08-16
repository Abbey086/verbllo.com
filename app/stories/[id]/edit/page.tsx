"use client"

import { useState, useEffect } from "react"
import { supabase } from "@/lib/supabase"
import { useAuth } from "@/hooks/useAuth"
import { useRouter } from "next/navigation"
import ProtectedRoute from "@/components/auth/protected-route"
import Navbar from "@/components/layout/navbar"
import Link from "next/link"

interface Story {
  id: string
  title: string
  description: string | null
  genre: string
  tags: string[]
  status: "draft" | "published" | "completed"
  author_id: string
  created_at: string
  updated_at: string
  view_count: number
  like_count: number
}

interface Chapter {
  id: string
  story_id: string
  title: string
  content: string
  chapter_number: number
  word_count: number
  created_at: string
  updated_at: string
}

export default function EditStoryPage({ params }: { params: { id: string } }) {
  return (
    <ProtectedRoute>
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <EditStoryContent storyId={params.id} />
      </div>
    </ProtectedRoute>
  )
}

function EditStoryContent({ storyId }: { storyId: string }) {
  const [story, setStory] = useState<Story | null>(null)
  const [chapters, setChapters] = useState<Chapter[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState("")
  const { user } = useAuth()
  const router = useRouter()

  useEffect(() => {
    fetchStoryAndChapters()
  }, [storyId, user])

  const fetchStoryAndChapters = async () => {
    if (!user) return

    try {
      // Fetch story
      const { data: storyData, error: storyError } = await supabase
        .from("stories")
        .select("*")
        .eq("id", storyId)
        .eq("author_id", user.id)
        .single()

      if (storyError) throw storyError
      setStory(storyData)

      // Fetch chapters
      const { data: chaptersData, error: chaptersError } = await supabase
        .from("chapters")
        .select("*")
        .eq("story_id", storyId)
        .order("chapter_number")

      if (chaptersError) throw chaptersError
      setChapters(chaptersData || [])
    } catch (error: any) {
      setError(error.message)
    } finally {
      setLoading(false)
    }
  }

  const updateStoryStatus = async (status: "draft" | "published" | "completed") => {
    if (!story) return

    try {
      const { error } = await supabase.from("stories").update({ status }).eq("id", story.id)

      if (error) throw error
      setStory({ ...story, status })
    } catch (error: any) {
      setError(error.message)
    }
  }

  const deleteStory = async () => {
    if (!story || !confirm("Are you sure you want to delete this story? This action cannot be undone.")) return

    try {
      const { error } = await supabase.from("stories").delete().eq("id", story.id)

      if (error) throw error
      router.push("/dashboard")
    } catch (error: any) {
      setError(error.message)
    }
  }

  if (loading) {
    return (
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="animate-pulse">
          <div className="h-8 bg-gray-200 rounded w-1/3 mb-4"></div>
          <div className="h-4 bg-gray-200 rounded w-1/2 mb-8"></div>
          <div className="space-y-4">
            <div className="h-32 bg-gray-200 rounded"></div>
            <div className="h-32 bg-gray-200 rounded"></div>
          </div>
        </div>
      </div>
    )
  }

  if (error || !story) {
    return (
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
          {error || "Story not found"}
        </div>
      </div>
    )
  }

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div className="mb-8">
        <div className="flex justify-between items-start">
          <div>
            <h1 className="text-3xl font-bold text-gray-900">{story.title}</h1>
            <p className="text-gray-600 mt-2">
              {story.genre} • {chapters.length} chapters • {story.status}
            </p>
          </div>
          <div className="flex gap-2">
            {story.status === "draft" && (
              <button
                onClick={() => updateStoryStatus("published")}
                className="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors"
              >
                Publish
              </button>
            )}
            {story.status === "published" && (
              <button
                onClick={() => updateStoryStatus("completed")}
                className="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors"
              >
                Mark Complete
              </button>
            )}
            <button
              onClick={deleteStory}
              className="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors"
            >
              Delete
            </button>
          </div>
        </div>
      </div>

      <div className="grid lg:grid-cols-3 gap-8">
        <div className="lg:col-span-2">
          <div className="bg-white rounded-lg shadow-sm border">
            <div className="px-6 py-4 border-b">
              <div className="flex justify-between items-center">
                <h2 className="text-xl font-semibold text-gray-900">Chapters</h2>
                <Link
                  href={`/stories/${story.id}/chapters/new`}
                  className="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors"
                >
                  Add Chapter
                </Link>
              </div>
            </div>
            <div className="divide-y">
              {chapters.length === 0 ? (
                <div className="p-6 text-center">
                  <p className="text-gray-500 mb-4">No chapters yet</p>
                  <Link
                    href={`/stories/${story.id}/chapters/new`}
                    className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-blue-600 bg-blue-50 hover:bg-blue-100 transition-colors"
                  >
                    Add your first chapter
                  </Link>
                </div>
              ) : (
                chapters.map((chapter) => (
                  <div key={chapter.id} className="p-6 hover:bg-gray-50">
                    <div className="flex justify-between items-start">
                      <div>
                        <h3 className="font-medium text-gray-900">
                          Chapter {chapter.chapter_number}: {chapter.title}
                        </h3>
                        <p className="text-sm text-gray-500 mt-1">{chapter.word_count} words</p>
                      </div>
                      <Link
                        href={`/stories/${story.id}/chapters/${chapter.id}/edit`}
                        className="text-blue-600 hover:text-blue-700 text-sm font-medium"
                      >
                        Edit
                      </Link>
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>
        </div>

        <div className="space-y-6">
          <div className="bg-white rounded-lg shadow-sm border p-6">
            <h3 className="text-lg font-semibold text-gray-900 mb-4">Story Stats</h3>
            <div className="space-y-3">
              <div className="flex justify-between">
                <span className="text-gray-600">Views</span>
                <span className="font-medium">{story.view_count}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-gray-600">Likes</span>
                <span className="font-medium">{story.like_count}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-gray-600">Chapters</span>
                <span className="font-medium">{chapters.length}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-gray-600">Total Words</span>
                <span className="font-medium">{chapters.reduce((sum, ch) => sum + ch.word_count, 0)}</span>
              </div>
            </div>
          </div>

          <div className="bg-white rounded-lg shadow-sm border p-6">
            <h3 className="text-lg font-semibold text-gray-900 mb-4">Story Details</h3>
            <div className="space-y-3">
              <div>
                <span className="text-sm text-gray-600">Genre</span>
                <p className="font-medium">{story.genre}</p>
              </div>
              {story.tags.length > 0 && (
                <div>
                  <span className="text-sm text-gray-600">Tags</span>
                  <div className="flex flex-wrap gap-1 mt-1">
                    {story.tags.map((tag) => (
                      <span key={tag} className="bg-gray-100 text-gray-700 px-2 py-1 rounded text-sm">
                        {tag}
                      </span>
                    ))}
                  </div>
                </div>
              )}
              <div>
                <span className="text-sm text-gray-600">Status</span>
                <p className="font-medium capitalize">{story.status}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
